<p align="center">
  <img src="public/img/riolem-logo.svg" alt="Riolem" width="160">
</p>

# Riolem — Sistema de gestión para taller textil

Riolem es un sistema web para administrar un taller textil: clientes, pedidos, producción, entregas, stock de insumos, alertas automáticas, reportes y notificaciones por Telegram. Está pensado para usarse tanto desde la computadora del taller como desde el celular (diseño *mobile-first*).

Proyecto final de la materia Seminario de Integración Profesional (SIP 2026 — Proyecto 27), desarrollado por **David León**.

---

## Funcionalidades

| Módulo | Qué permite |
|---|---|
| **Panel** | Resumen del día: pedidos abiertos, demorados, próximas entregas, alertas activas. |
| **Clientes** | Alta, baja, modificación y consulta de clientes con su historial de pedidos. |
| **Pedidos** | Pedidos con varias líneas de prenda, tela elegida por línea, fecha estimada, historial de cambios y cancelación. |
| **Producción** | Avance de pedidos por estado (pendiente → en producción ⇄ pausado → finalizado → entregado) y registro de observaciones. |
| **Entregas y agenda** | Registro de entregas y calendario de entregas próximas. |
| **Tipos de prenda y recetas** | Catálogo de prendas con su receta (metros de tela y avíos por unidad). |
| **Stock de insumos** | Insumos, stock mínimo, movimientos de ingreso/egreso y **descuento automático** al pasar un pedido a producción (se devuelve si se cancela). |
| **Alertas** | Detección de stock bajo y pedidos demorados, con revisión diaria automática. |
| **Notificaciones por Telegram** | Envío de alertas a un grupo de Telegram mediante un bot configurable desde el sistema. |
| **Reportes** | Estadísticas con gráficos, vista imprimible (PDF desde el navegador) y exportación CSV para Excel. |
| **Usuarios y roles** | Gestión de usuarios, activación/desactivación, cambio de rol y matriz de permisos. |
| **Cuenta** | Inicio de sesión, recuperación de contraseña por correo y cambio de contraseña desde el perfil. |

### Roles

| Rol | Acceso |
|---|---|
| **Administrador** | Todo el sistema, incluidos usuarios, roles, configuración y cierre de alertas. |
| **Responsable** | Pedidos, clientes, entregas, agenda, stock, tipos de prenda, alertas y reportes. |
| **Operario** | Panel, consulta de pedidos y producción (no puede marcar pedidos como entregados). |

---

## Tecnologías

- **PHP 8.3** y **Laravel 13** (MVC)
- **Blade** + **Bootstrap 5.3** (por CDN, no requiere Node/npm)
- **MySQL**
- API de bots de **Telegram**
- Entorno de desarrollo: Laragon (Windows), Git y GitHub

---

## Instalación local

### Requisitos

- PHP 8.3 o superior
- Composer
- MySQL (o MariaDB)
- Laragon, XAMPP o un entorno equivalente

### Pasos

```bash
# 1. Clonar el repositorio
git clone https://github.com/dleon14g/riolem.git
cd riolem

# 2. Instalar dependencias
composer install

# 3. Crear el archivo de entorno y la clave de la aplicación
cp .env.example .env
php artisan key:generate
```

4. Crear una base de datos vacía (por ejemplo `riolem`) y completar en `.env`:

```env
APP_NAME=Riolem
APP_URL=http://riolem.test
APP_LOCALE=es
APP_TIMEZONE=America/Argentina/Buenos_Aires

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=riolem
DB_USERNAME=root
DB_PASSWORD=
```

5. Crear las tablas y cargar los datos iniciales:

```bash
php artisan migrate --seed
```

6. (Opcional) Cargar datos de demostración (clientes, pedidos, insumos, alertas):

```bash
php artisan db:seed --class=DatosDemoSeeder
```

7. Levantar el sistema:

```bash
php artisan serve
```

Con Laragon alcanza con dejar el proyecto en `C:\laragon\www\riolem` y entrar a `http://riolem.test`.

### Usuarios iniciales

El seeder crea estos usuarios para probar los tres roles:

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@riolem.test` | `admin1234` |
| Responsable | `responsable@riolem.test` | `responsable1234` |
| Operario | `operario@riolem.test` | `operario1234` |

Los usuarios de `DatosDemoSeeder` usan la contraseña `demo1234`.

> ⚠️ **Antes de usar el sistema en el taller**, cambiá estas contraseñas (o creá usuarios nuevos con correos reales) y desactivá los de prueba.

---

## Configuración

### Notificaciones por Telegram

Se configuran desde **Más → Configuración** (solo administrador), sin tocar el `.env`:

1. Crear un bot con [@BotFather](https://t.me/BotFather) y copiar el token.
2. Agregar el bot al grupo del taller y obtener el `chat_id` del grupo.
3. Cargar token y `chat_id` en Configuración y usar el botón **Probar envío**.
4. Activar **Enviar notificaciones automáticas**.

El token se guarda cifrado en la base de datos con la `APP_KEY` de la aplicación.

### Revisión automática de alertas

La revisión diaria de stock bajo y pedidos demorados se ejecuta con el *scheduler* de Laravel. La hora se define en Configuración (por defecto, 08:00).

- **En desarrollo:** dejar abierta una terminal con
  ```bash
  php artisan schedule:work
  ```
- **En producción (Windows):** crear una tarea en el Programador de tareas que ejecute cada 1 minuto, en la carpeta del proyecto:
  ```bash
  php artisan schedule:run
  ```

Para ejecutar la revisión a mano: `php artisan riolem:detectar-alertas`. Las alertas también se recalculan al registrar movimientos de stock, al modificar insumos y al abrir la pantalla de Alertas.

### Correo (recuperación de contraseña)

En desarrollo, con `MAIL_MAILER=log`, los correos se escriben en `storage/logs/laravel.log`. En producción hay que configurar un servidor SMTP, por ejemplo:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=cuenta@gmail.com
MAIL_PASSWORD=contraseña_de_aplicacion
MAIL_FROM_ADDRESS=cuenta@gmail.com
MAIL_FROM_NAME="Riolem"
```

---

## Puesta en producción

1. En `.env`: `APP_ENV=production` y `APP_DEBUG=false`.
2. Configurar el SMTP real y los correos reales de los usuarios.
3. Cambiar las contraseñas de los usuarios iniciales.
4. Programar `php artisan schedule:run` cada minuto.
5. Optimizar la aplicación:
   ```bash
   php artisan optimize
   ```

Si después de cambiar el `.env` o las rutas el sistema no toma los cambios, ejecutar `php artisan optimize:clear`.

---

## Estructura principal

```
app/
├── Console/Commands/   Comando de detección de alertas
├── Http/Controllers/   Controladores por módulo
├── Http/Middleware/    VerificarRol (permisos por rol)
├── Http/Requests/      Validaciones de formularios
├── Models/             Modelos Eloquent
└── Services/           ConsumoInsumos, DetectorAlertas, GeneradorReportes, TelegramService
database/
├── migrations/         Estructura de la base de datos
└── seeders/            Datos iniciales y de demostración
resources/views/        Vistas Blade por módulo
routes/web.php          Rutas y permisos por rol
routes/console.php      Tareas programadas
```

---

## Autor

**David León** — SIP 2026, Proyecto 27.
