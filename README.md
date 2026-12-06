# YoguiFit

Web del centro de terapia deportiva y masaje Thai Fusión **YoguiFit**. Permite ver los servicios y sus precios, reservar cita y consultar tus citas con una cuenta de usuario. También tiene un panel para el administrador.

Disponible en español, inglés, alemán y portugués.

👉 **Web publicada:** https://prodaw2627mma.vercel.app

Hecha con Laravel 13, Tailwind y PostgreSQL.

---

## Cómo verla en tu ordenador

### Qué necesitas

- **PHP 8.4 o superior** (`php -v` para ver la versión)
- **Composer**

### Pasos

Abre una terminal en la carpeta del proyecto y ejecuta:

**1. Instalar las dependencias**

```bash
composer install
```

**2. Crear el fichero de configuración**

```bash
cp .env.example .env
php artisan key:generate
```

En Windows, en lugar de `cp` usa `copy .env.example .env`.

**3. Preparar la base de datos**

Abre el fichero `.env` y cambia esta línea:

```
DB_CONNECTION=pgsql
```

por esta:

```
DB_CONNECTION=sqlite
```

Después ejecuta:

```bash
php artisan migrate --seed
```

Si te pregunta si quieres crear el fichero de la base de datos, responde **yes**.

**4. Crear el usuario administrador**

Cambia `1234` por la contraseña que quieras:

```bash
ADMIN_PASSWORD=1234 php artisan db:seed --class=AdminSeeder
```

En Windows (PowerShell):

```powershell
$env:ADMIN_PASSWORD="1234"; php artisan db:seed --class=AdminSeeder
```

**5. Arrancar la web**

```bash
php artisan serve
```

Abre http://localhost:8000 en el navegador. ¡Listo!

Para entrar como administrador: usuario `admin` y la contraseña que pusiste en el paso 4.

---

## Cosas a tener en cuenta

- **Para que se pueda reservar hora**, el administrador tiene que abrir el mes en **Panel → Agenda**.
- **No hace falta `npm`** para ver la web, porque los estilos ya vienen preparados. Solo si cambias el CSS o el JavaScript, ejecuta `npm install` y `npm run dev` en otra terminal.
- **El inicio de sesión con Google y el pago con tarjeta (Stripe)** solo aparecen si pones sus claves en el `.env`. Sin ellas, el resto de la web funciona igual.
- **Para pasar los tests:** `php artisan test`

## Si algo falla

| Problema | Solución |
|---|---|
| `composer install` da error de versión | Necesitas PHP 8.4 o superior. |
| Todas las páginas dan error 500 | Mira el final de `storage/logs/laravel.log`. Si pone `could not find driver`, activa la extensión `pdo_sqlite` en el `php.ini`. |
| `No application encryption key` | Ejecuta `php artisan key:generate`. |
| `no such table` | Ejecuta `php artisan migrate --seed`. |
| No salen horas al reservar | Abre el mes en Panel → Agenda. |
