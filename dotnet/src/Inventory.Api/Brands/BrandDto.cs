using System.ComponentModel.DataAnnotations;

namespace Inventory.Api.Brands;

public record BrandDto(int Id, string Name, bool Active);

/// <summary>The body for creating or replacing a brand.</summary>
public record BrandRequest(
    [Required, StringLength(255)] string Name,
    [Required] bool? Active);
