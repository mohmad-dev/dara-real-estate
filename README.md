# Matrahi Real Estate Platform (`matrahi.co190.com`)

**Status:** Live First Release — Early Rollout  
**Live Web:** [matrahi.co190.com](https://matrahi.co190.com) · **3D Map:** [matrahi.co190.com/map](https://matrahi.co190.com/map) · **Android App:** [matrahi.co190.com/download/app](https://matrahi.co190.com/download/app)

---

## Overview
End-to-end real-estate brokerage platform built as a **9-domain Modular Monolith** with an Arabic RTL web platform, interactive 3D neighborhood maps, agent/reviewer moderation dashboards, a versioned REST API, and a companion Flutter Android application.

## Architecture

```mermaid
flowchart TB
    WEB["Arabic RTL Web + MapLibre GL JS 3D Map"] --> API["Laravel 13 Modular Monolith (/api/v1)"]
    APP["Flutter Android App (21.1 MB)"] --> API
    ADM["Filament 5 Agent & Reviewer Dashboards"] --> API
    API --> DOM["9 Business Domains (Properties, Owners, Customers, Viewings, Deals, Finance, Users, Notifications, Reports)"]
    DOM --> PG[("PostgreSQL 18.7 (Transactions + Row Locking + Phone Encryption)")]
    API --> VPS["Ubuntu VPS · Nginx · SSL · Queue Workers · Daily Backups · UFW/Fail2Ban"]
```

## Key Engineering Indicators
- **Modular Backend:** **9 business domains**, `/api/v1` REST API, encrypted customer/owner phone numbers, server-side authorization, and transactional row-locked viewing reservations.
- **Web, 3D Geo & SEO:** Interactive 3D MapLibre GL JS maps covering **24 local areas**, sub-20-second 3-step property recommendation flow, Schema.org JSON-LD, and **44 dynamically generated sitemap pages**.
- **Mobile & Infrastructure:** Flutter Android app optimized from **60 MB down to 21.1 MB**, deployed on Ubuntu VPS with Nginx, Let's Encrypt SSL, PostgreSQL, queue workers, daily backups, UFW, and Fail2Ban.

## Tech Stack
`PHP 8.4` · `Laravel 13` · `Filament 5` · `Livewire 4` · `PostgreSQL 18.7` · `Tailwind CSS 4` · `Alpine.js` · `MapLibre GL JS` · `Flutter` · `Dart` · `Riverpod` · `GoRouter` · `Dio` · `Ubuntu VPS` · `Nginx`
