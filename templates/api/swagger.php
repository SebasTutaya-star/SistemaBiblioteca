<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Swagger UI · API REST Biblioteca I.E.P. San Juan</title>
  <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
  <style>
    body { margin: 0; background: #f8f9ff; font-family: system-ui, -apple-system, sans-serif; }
    .topbar-custom { background: #1e3a8a; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
    .topbar-custom a { color: #dbeafe; text-decoration: none; font-size: 14px; }
  </style>
</head>
<body>
  <header class="topbar-custom">
    <strong>Biblioteca Escolar I.E.P. San Juan — Documentación OpenAPI 3.0 (Swagger UI)</strong>
    <div>
      <a href="<?= $v->e($specUrl) ?>" target="_blank" rel="noopener">Descargar openapi.json</a> ·
      <a href="index.php?p=inicio">Volver al sistema</a>
    </div>
  </header>
  <div id="swagger-ui"></div>
  <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
  <script>
    window.onload = function () {
      SwaggerUIBundle({
        url: <?= json_encode($specUrl, JSON_UNESCAPED_SLASHES) ?>,
        dom_id: '#swagger-ui',
        deepLinking: true,
        persistAuthorization: true
      });
    };
  </script>
</body>
</html>
