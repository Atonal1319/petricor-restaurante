# Previsualización en Python para Petricor Restaurante (sin XAMPP/PHP/MySQL)

Este servidor permite visualizar y probar toda la interfaz e interactividad de **Petricor Restaurante** usando únicamente **Python 3** (en memoria), sirviendo directamente los recursos (`public/assets`) y vistas de la carpeta vecina `../petricor-restaurante` sin modificar el repositorio original.

## Cómo ejecutarlo

```bash
python3 preview_server.py
```

Luego abre en el navegador:
- **http://127.0.0.1:8080**

Si quieres usar otro puerto:

```bash
PORT=8081 python3 preview_server.py
```

Para detenerlo, presiona `Ctrl + C` en la terminal.
