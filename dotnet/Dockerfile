# Build:  docker build -t inventory-api dotnet
FROM mcr.microsoft.com/dotnet/sdk:10.0 AS build
WORKDIR /src

# Project files first: packages are only restored again when one of these changes.
COPY Directory.Build.props ./
COPY src/Inventory.Core/Inventory.Core.csproj src/Inventory.Core/
COPY src/Inventory.Api/Inventory.Api.csproj src/Inventory.Api/
RUN dotnet restore src/Inventory.Api

COPY src/ src/
RUN dotnet publish src/Inventory.Api --no-restore --configuration Release --output /app /p:UseAppHost=false

# Chiseled: no shell, no package manager, and a user that isn't root.
FROM mcr.microsoft.com/dotnet/aspnet:10.0-noble-chiseled
WORKDIR /app
COPY --from=build /app .
EXPOSE 8080
ENTRYPOINT ["dotnet", "Inventory.Api.dll"]
