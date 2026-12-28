using System.Security.Claims;
using Inventory.Api.Auth;
using Inventory.Core.Data;
using Inventory.Core.Orders;
using Inventory.Core.Users;
using Microsoft.AspNetCore.Http.HttpResults;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Api.Orders;

public static class OrderEndpoints
{
    public static void MapOrders(this IEndpointRouteBuilder app)
    {
        var orders = app.MapGroup("/api/orders").WithTags("Orders");

        orders.MapGet("/", List).RequireAuthorization(Permissions.ViewOrder).WithSummary("List orders, newest first").ProducesValidationProblem();
        orders.MapGet("/{id:int}", Get).RequireAuthorization(Permissions.ViewOrder).WithSummary("Get one order with its lines");
        orders.MapPost("/", Create).RequireAuthorization(Permissions.CreateOrder).WithSummary("Create an order and take its lines out of stock").ProducesValidationProblem()
            .ProducesProblem(StatusCodes.Status409Conflict);
        orders.MapPut("/{id:int}", Update).RequireAuthorization(Permissions.UpdateOrder).WithSummary("Replace an order's customer and lines, and adjust stock").ProducesValidationProblem()
            .ProducesProblem(StatusCodes.Status404NotFound)
            .ProducesProblem(StatusCodes.Status409Conflict);
    }

    private static async Task<Ok<PagedResult<OrderSummaryDto>>> List([AsParameters] OrderQuery query, StockDbContext db, CancellationToken ct)
    {
        var orders = db.Orders.AsNoTracking();

        if (!string.IsNullOrWhiteSpace(query.Search))
        {
            var search = query.Search.Trim();
            orders = orders.Where(o => o.BillNo.Contains(search) || o.CustomerName.Contains(search));
        }

        if (query.Paid is { } paid)
        {
            orders = orders.Where(o => o.Paid == paid);
        }

        return TypedResults.Ok(await orders
            .OrderByDescending(o => o.Id)
            .Select(o => new OrderSummaryDto(o.Id, o.BillNo, o.Date, o.CustomerName, o.Items.Count, o.Net, o.Paid))
            .ToPageAsync(query, ct));
    }

    private static async Task<Results<Ok<OrderDto>, NotFound>> Get(int id, StockDbContext db, CancellationToken ct)
    {
        var order = await db.Orders.AsNoTracking().Include(o => o.Items).FirstOrDefaultAsync(o => o.Id == id, ct);

        return order is null ? TypedResults.NotFound() : TypedResults.Ok(OrderDto.From(order));
    }

    private static async Task<Results<Created<OrderDto>, ProblemHttpResult>> Create(
        CreateOrderRequest request, ClaimsPrincipal user, OrderService orders, CancellationToken ct) =>
        await orders.CreateAsync(request.ToDraft(), user.Id(), ct) switch
        {
            OrderResult.Saved(var order) => TypedResults.Created($"/api/orders/{order.Id}", OrderDto.From(order)),
            var refused => Refuse(refused),
        };

    private static async Task<Results<Ok<OrderDto>, ProblemHttpResult>> Update(
        int id, UpdateOrderRequest request, OrderService orders, CancellationToken ct) =>
        await orders.UpdateAsync(id, request.ToDraft(), request.Paid, ct) switch
        {
            OrderResult.Saved(var order) => TypedResults.Ok(OrderDto.From(order)),
            var refused => Refuse(refused),
        };

    private static ProblemHttpResult Refuse(OrderResult result) => result switch
    {
        OrderResult.NotFound => TypedResults.Problem(statusCode: StatusCodes.Status404NotFound),
        OrderResult.ProductUnavailable(var id) => TypedResults.Problem(
            $"Product {id} does not exist or is not available.", statusCode: StatusCodes.Status400BadRequest),
        OrderResult.NotEnoughStock(var name, var left) => TypedResults.Problem(
            $"Not enough stock for \"{name}\" ({left} left).", statusCode: StatusCodes.Status409Conflict),
        _ => throw new InvalidOperationException($"Unexpected result {result}."),
    };
}
