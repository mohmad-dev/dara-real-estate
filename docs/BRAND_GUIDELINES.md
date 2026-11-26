# Brand Identity & Architectural Design System

## 1. Positioning & Voice
- **Target Audience:** Homebuyers, families, renters, and property investors across **Beni Suef & New Beni Suef**.
- **Brand Character:** Calm architectural authority, radical inventory transparency (30-day verification discipline, cash vs. installment clarity, tenancy disclosure, strict phone privacy). No hype buzzwords or generic startup clichés.

## 2. Color System
| Token | Hex | Usage |
| :--- | :--- | :--- |
| `--bg-canvas` | `#F7F5F0` | Warm travertine global page background |
| `--bg-surface` | `#FFFFFF` | Elevated editorial property & content cards |
| `--bg-recess` | `#EFECE5` | Tonal recessed areas & comparison highlights |
| `--bg-obsidian` | `#0E1111` | Hero dark scrim base, manifesto band, enterprise footer |
| `--bg-slate` | `#171C1B` | Dark slate surfaces inside obsidian bands |
| `--border-hairline` | `#E4DFD5` | Crisp 1px architectural card borders |
| `--brand-emerald` | `#0D4A3E` | Primary CTA fills & active verification emphasis |
| `--brand-emerald-dark` | `#09362D` | Hover state for primary CTAs |
| `--brand-brass` | `#A67C46` | Eyebrows, price/m² highlights, milestone numerals |
| `--brand-brass-dark` | `#8A622F` | High-contrast brass labels on light surfaces |

## 3. Typography
- **Primary Typeface:** `IBM Plex Sans Arabic` (`300`, `400`, `500`, `600`, `700`) across both Public Website and Filament 5 Admin Panel. Never italic, never `800`/`900`.
- **Technical / Financial Monospace:** `Geist Mono` (`400`, `500`, `600`) for property codes (`BS-000001`), EGP prices, price per m², and installment tables.

## 4. Motion & Elevation
- **Motion Curve:** `cubic-bezier(0.22, 1, 0.36, 1)` (`duration-300` for color/opacity, `duration-500`–`700` for reveal & layout transitions), honoring `prefers-reduced-motion: reduce`.
- **Touch & Accessibility:** Minimum `44x44px` interactive targets, `4.5:1+` contrast, visible focus rings, `active:scale-[0.98]` feedback.
