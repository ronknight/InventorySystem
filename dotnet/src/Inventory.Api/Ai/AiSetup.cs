using System.Threading.RateLimiting;
using Inventory.Api.Auth;
using Inventory.Core.Search;
using Microsoft.AspNetCore.RateLimiting;
using Microsoft.Extensions.AI;
using Microsoft.Extensions.Options;
using OllamaSharp;

namespace Inventory.Api.Ai;

public static class AiSetup
{
    public const string AiLimit = "ai";

    public static void AddInventoryAi(this WebApplicationBuilder builder)
    {
        builder.Services.AddOptions<AiOptions>().BindConfiguration("Ai").ValidateDataAnnotations().ValidateOnStart();

        // The only place that knows which provider is used; features ask for IEmbeddingGenerator.
        builder.Services.AddSingleton<IEmbeddingGenerator<string, Embedding<float>>>(services =>
        {
            var ai = services.GetRequiredService<IOptions<AiOptions>>().Value;
            return ai.Provider switch
            {
                AiProvider.Ollama => new OllamaApiClient(ai.Endpoint, ai.EmbeddingModel),
                _ => new NoEmbeddings(),
            };
        });

        builder.Services.AddSingleton(services =>
        {
            var ai = services.GetRequiredService<IOptions<AiOptions>>().Value;
            return new EmbeddingPrefixes(ai.DocumentPrefix, ai.QueryPrefix);
        });
        builder.Services.AddSingleton<ProductIndex>();
        builder.Services.AddScoped<ProductSearch>();

        // Hosted models are paid per request, so one user can't use them without end.
        builder.Services.Configure<RateLimiterOptions>(limiter => limiter.AddPolicy(AiLimit, context =>
            RateLimitPartition.GetFixedWindowLimiter(context.User.Id(), _ => new FixedWindowRateLimiterOptions
            {
                PermitLimit = context.RequestServices.GetRequiredService<IOptions<AiOptions>>().Value.RequestsPerMinute,
                Window = TimeSpan.FromMinutes(1),
            })));
    }

    private sealed class NoEmbeddings : IEmbeddingGenerator<string, Embedding<float>>
    {
        public Task<GeneratedEmbeddings<Embedding<float>>> GenerateAsync(
            IEnumerable<string> values, EmbeddingGenerationOptions? options = null, CancellationToken cancellationToken = default) =>
            throw new AiUnavailableException("No AI provider is set up (Ai:Provider).");

        public object? GetService(Type serviceType, object? serviceKey = null) => null;

        public void Dispose()
        {
        }
    }
}
