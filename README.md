<div align="center">

# 📡 Monitor Hogar

**Monitoreo de red doméstica: dispositivos, internet y cámaras en un solo panel**

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Apache](https://img.shields.io/badge/Apache-D22128?style=for-the-badge&logo=apache&logoColor=white)
![Ubuntu](https://img.shields.io/badge/Ubuntu_Server-E95420?style=for-the-badge&logo=ubuntu&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)

</div>

---

## 🏠 ¿Qué es?

Un panel web autoalojado que vigila la red LAN de la casa: detecta qué dispositivos están conectados, registra cortes de internet y muestra las cámaras IP, todo desde un servidor Linux pequeño.

---

## ✨ Funcionalidades

| Módulo | Qué hace |
|---|---|
| 📊 **Dashboard** | Estado general de la red, dispositivos en línea y últimos eventos |
| 💻 **Dispositivos** | Inventario de equipos detectados en la LAN, con alias y estado online/offline |
| 🌐 **Internet** | Registro de caídas y recuperaciones del servicio, con resolución automática del evento |
| 📹 **Cámaras** | Visor en cuadrícula de cámaras IP (A9 / V720) |
| 📝 **Eventos** | Bitácora de conexiones, desconexiones y cortes |
| 📈 **Reportes** | Gráficos de disponibilidad y actividad |
| 👤 **Usuarios** | Inicio de sesión y gestión de usuarios |

---

## 🧱 Arquitectura

```text
monitor-hogar/
├── api/        → endpoints JSON (devices, events, network, stats, cameras, users)
├── pages/      → vistas del panel (dashboard, devices, events, reports, cameras, users)
├── includes/   → layout, sidebar, topbar, auth y helpers
├── cron/       → tareas programadas (escaneo de red y chequeo de internet)
├── assets/     → CSS y JS (gráficos y gestión de dispositivos)
└── config/     → configuración de la app y la base de datos
```

---

## 🚀 Instalación

**Requisitos:** Ubuntu/Debian, Apache, PHP, MySQL y `nmap` o `arp-scan`

```bash
git clone https://github.com/luisfernando2607/monitor-hogar.git /var/www/html/monitor
sudo apt install nmap arp-scan
# Configura credenciales en config/database.php y la URL en config/config.php
```

Programa las tareas con `crontab -e`:

```cron
*/10 * * * * php /var/www/html/monitor/cron/scan_devices.php
*/5  * * * * php /var/www/html/monitor/cron/check_internet.php
```

Si algo no responde, abre `diagnostic.php` para revisar la configuración.

---

## 🗺️ Próximos pasos

- [ ] Migración a **Slim 4** con middlewares PSR-7 / PSR-15
- [ ] Notificaciones de cortes por WhatsApp o Telegram

---

<div align="center">

Desarrollado por **[Luis Fernando Flores](https://github.com/luisfernando2607)** · DevStar · Guayaquil, Ecuador 🇪🇨

</div>
