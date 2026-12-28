using Inventory.Core.Data;
using Inventory.Core.Orders;
using Microsoft.AspNetCore.Http.HttpResults;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Api.Orders;

public static class OrderEndpoints
{
    // Until sign-in exists (Stage 09), orders belong to the built-in admin.
    private const int AdminId = 1;

    public static void MapOrders(this IEndpointRouteBuilder app)
    {
        var orders = app.MapGroup("/api/orders").WithTags("Orders");

        orders.MapGet("/{id:int}", Get);
        orders.MapPost("/", Create);
        orders.MapPut("/{id:int}", Update);
    }

    private static async Task<Results<Ok<OrderDto>, NotFound>> Get(int id, StockDbContext db, CancellationToken ct)
    {
        var order = await db.Orders.AsNoTracking().Include(o => o.Items).FirstOrDefaultAsync(o => o.Id == id, ct);

        return order is null ? TypedResults.NotFound() : TypedResults.Ok(OrderDto.From(order));
    }

    private static async Task<Results<Created<OrderDto>, ProblemHttpResult>> Create(
        CreateOrderRequest request, OrderService orders, CancellationToken ct) =>
        await orders.CreateAsync(request.ToDraft(), AdminId, ct) switch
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
