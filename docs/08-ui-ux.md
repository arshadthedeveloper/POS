# 08 — UI / UX

## 1. Design system

* **Tokens**: `colors`, `spacing` (4-px grid), `radii`, `typography`, `shadows`, `motion`.
* **Light + dark** themes, customisable accent per tenant (logo + 1 brand colour).
* **Component library**: built on **shadcn/ui** + Tailwind for the admin web, native equivalents
  in React Native (`tamagui` or custom primitives) for the mobile app.
* **Iconography**: Lucide.
* **Type scale**: 12 / 14 / 16 / 20 / 24 / 32 / 40, Inter font.
* **Accessibility**: WCAG 2.1 AA — colour contrast ≥ 4.5:1, focus rings, keyboard navigation,
  screen-reader labels, `prefers-reduced-motion` respected.
* **i18n**: `react-i18next`; bidi (RTL) supported via Tailwind logical properties.

## 2. Screen inventory (admin web)

> 📐 Wireframes are described as text (ASCII layouts) so engineering can build straight away.
> High-fidelity Figma references live in `docs/diagrams/figma-links.md` (placeholder).

### 2.1 Login

```
┌──────────────────────────────────────────────────┐
│  [Logo]   MyPOS                                   │
│                                                  │
│      Sign in to your business                    │
│      ┌────────────────────────────────────┐      │
│      │ Email                              │      │
│      └────────────────────────────────────┘      │
│      ┌────────────────────────────────────┐      │
│      │ Password                       👁  │      │
│      └────────────────────────────────────┘      │
│      [ Remember me ]      Forgot password?       │
│      [        Sign in        ]                   │
│                                                  │
│      Don't have an account?  Start free trial    │
└──────────────────────────────────────────────────┘
```

### 2.2 Dashboard

```
┌─Sidebar──────┬─Topbar (search, tenant switcher, notifications, user)───────┐
│ ▢ Dashboard  │                                                              │
│ ▢ POS        │  Today's sales      Monthly sales     Revenue      Orders   │
│ ▢ Orders     │  $1,234             $34,567           $128,900     312      │
│ ▢ Catalog    │  ▲ 12%              ▲ 8%              ▲ 22%        ▲ 4%     │
│ ▢ Inventory  │                                                              │
│ ▢ Customers  │  ┌────────────────────────┐  ┌────────────────────────┐     │
│ ▢ Employees  │  │ Sales (last 30 days)   │  │ Top products           │     │
│ ▢ Restaurant │  │   (line chart)         │  │ 1. Latte      $4,210   │     │
│ ▢ Reports    │  └────────────────────────┘  │ 2. Sandwich   $3,109   │     │
│ ▢ Marketing  │                              │ 3. Cookie     $1,801   │     │
│ ▢ Website    │  ┌────────────────────────┐  └────────────────────────┘     │
│ ▢ Settings   │  │ Inventory alerts (3)   │                                  │
│ ▢ Billing    │  │ - Milk: 2 left         │  Recent transactions             │
└──────────────┴──┴────────────────────────┴──────────────────────────────────┘
```

### 2.3 POS screen (web)

```
┌─Categories ─┬─Products grid (search, filters)──────────┬─Cart─────────────┐
│ All         │  ┌──┐ ┌──┐ ┌──┐ ┌──┐ ┌──┐                │ Latte    x2  $9 │
│ Coffee      │  │  │ │  │ │  │ │  │ │  │                │ Cookie   x1  $3 │
│ Food        │  └──┘ └──┘ └──┘ └──┘ └──┘                │ ───────────────  │
│ Pastries    │  ┌──┐ ┌──┐ ┌──┐ ┌──┐ ┌──┐                │ Subtotal     $12 │
│ Drinks      │  │  │ │  │ │  │ │  │ │  │                │ Discount     -$1 │
│ + New       │  └──┘ └──┘ └──┘ └──┘ └──┘                │ Tax (8%)     $0.96│
│             │  Barcode/SKU [_____________] 🔍           │ Total       $11.96│
│             │                                          │  [  Charge  ]    │
│             │  Customer: walk-in   [Assign customer]   │  [ Save bill ]   │
└─────────────┴──────────────────────────────────────────┴──────────────────┘
```

### 2.4 Charge modal (split payments)

```
┌─Charge $11.96 ─────────────────────────────────┐
│ Method:  ◉ Card  ○ Cash  ○ UPI  ○ Wallet      │
│                                                │
│  Tap/insert card on terminal…                  │
│  [ Cancel ]                       [ Done ]     │
│                                                │
│  Or split:  + Add another payment              │
└────────────────────────────────────────────────┘
```

### 2.5 Restaurant table layout

```
┌─Floor: "Main"  ▾ ──── [+ Table] [+ Section] ────────────────────┐
│  ┌───┐  ┌───┐  ┌───┐    ┌──────┐                                │
│  │ 1 │  │ 2 │  │ 3 │    │  4   │  ⬤ open  ⬤ ordered  ⬤ ready  │
│  └───┘  └───┘  └───┘    └──────┘                                │
│  ┌──────┐  ┌───┐  ┌───┐                                         │
│  │  5   │  │ 6 │  │ 7 │                                         │
│  └──────┘  └───┘  └───┘                                         │
└─────────────────────────────────────────────────────────────────┘
```

### 2.6 Inventory

```
┌─Products  Variants  Stock  Transfers  Adjustments  Suppliers  POs───────┐
│  Filters: outlet ▾  category ▾  brand ▾   only low-stock ☐               │
│  ┌────────────────────────────────────────────────────────────────────┐  │
│  │ SKU      │ Name        │ Warehouse │ On hand │ Reserved │ Cost     │  │
│  │ ESP-001  │ Espresso bn │ Main      │  12     │  2       │ $11.00   │  │
│  │ MLK-2L   │ Milk 2L     │ Main      │  2 ⚠    │  0       │ $1.40    │  │
│  └────────────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────────────┘
```

### 2.7 Reports

```
┌─Sales  Inventory  P&L  Tax  Customers  Employees ─────────────┐
│  Date range: [Last 30 days ▾]   Outlet: [All ▾]               │
│                                                                │
│  ┌─Revenue──────────────┐  ┌─Orders ───────────────┐           │
│  │   (line)             │  │   (bar)               │           │
│  └──────────────────────┘  └───────────────────────┘           │
│                                                                │
│  Export: [ PDF ] [ Excel ]   Schedule email: [ Set up ]       │
└────────────────────────────────────────────────────────────────┘
```

### 2.8 Super-admin

```
┌─Tenants  Plans  Coupons  Revenue  Tickets  Settings ─────────┐
│  Filters: status ▾  plan ▾  region ▾   Search [_______]      │
│  ┌────────────────────────────────────────────────────────┐  │
│  │ acme        Growth   ●Active   $49/mo   42 outlets     │  │
│  │ baristapro  Starter  ●Trial    -        1 outlet       │  │
│  │ delhi-spice Enterprise ●Past-due $149/mo 12 outlets    │  │
│  └────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────┘
```

## 3. Mobile app screens

* **Auth** — sign-in, 2FA, biometric unlock.
* **Dashboard** — KPI cards, sparkline charts.
* **POS** — product grid, cart, payments, receipt share.
* **Orders** — list, detail, refund.
* **Inventory** — search, stock view, quick adjustments.
* **Reports** — top-line numbers, share.
* **Notifications** — bell icon with channel filters.
* **Settings** — printer, scanner pairing, sync status, logout.

## 4. UX patterns

* **Empty states** with primary CTA and an illustration.
* **Optimistic updates** for cart, KDS status, table moves.
* **Skeleton loaders**, never bare spinners on first load.
* **Keyboard shortcuts** on POS web (`F2` search, `F4` discount, `F8` charge).
* **Undo toasts** for destructive operations (10 s).
* **Tenant branding** banner only on storefront, never in the back-office.
