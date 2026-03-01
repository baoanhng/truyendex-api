# Goal Description

Implement Swagger UI in the Laravel application to document and test the API endpoints using `darkaonline/l5-swagger`.

## Proposed Changes

### Setup and Configuration
- Request to install `darkaonline/l5-swagger` package via Composer.
- Publish the L5-Swagger config and view files using Artisan.
- Set `L5_SWAGGER_GENERATE_ALWAYS=true` and `L5_SWAGGER_CONST_HOST={{APP_URL}}/api` in your [.env](file:///Users/tuananhnguyendang/Wibu/truyendex/truyendex-api/.env) for convenience during development.

### Add Swagger Base Annotations
- **[MODIFY]** [app/Http/Controllers/Controller.php](file:///Users/tuananhnguyendang/Wibu/truyendex/truyendex-api/app/Http/Controllers/Controller.php)
  Add the required OpenAPI base annotations (`@OA\Info` and `@OA\Server`) to [Controller.php](file:///Users/tuananhnguyendang/Wibu/truyendex/truyendex-api/app/Http/Controllers/Controller.php). This provides the root specification for Swagger to build upon.

### Add Example Endpoint Annotation
- **[MODIFY]** (One of your existing controllers)
  Pick a simple existing controller (e.g., an auth controller or public controller) to add an `@OA\Get` or `@OA\Post` block to document it and show you how it's done.

## Verification Plan

### Automated Tests
Run `php artisan l5-swagger:generate` to verify the OpenAPI schema compiles without any syntax errors. 

### Manual Verification
- You will need to start your local dev server (`php artisan serve` or Sail/Docker).
- Navigate to `/api/documentation` to verify the Swagger UI loads successfully and displays the sample documented endpoint.
