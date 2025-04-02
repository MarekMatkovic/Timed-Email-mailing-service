<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Swagger UI</title>
    <!-- Swagger UI CSS -->
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.1.0/swagger-ui.css" />
</head>
<body>
<div id="swagger-ui"></div>

<!-- Swagger UI JS -->
<script src="https://unpkg.com/swagger-ui-dist@5.1.0/swagger-ui-bundle.js"></script>
<script src="https://unpkg.com/swagger-ui-dist@5.1.0/swagger-ui-standalone-preset.js"></script>

<script>
    window.onload = () => {
        SwaggerUIBundle({
            url: "apidoc.yaml",
            dom_id: "#swagger-ui",
        });
    };
</script>
</body>
</html>
