import { useQuery } from '@tanstack/react-query';
import { api } from '@/lib/api';
import { money } from '@/lib/cn';
import {
  LineChart, Line, XAxis, YAxis, Tooltip, ResponsiveContainer, CartesianGrid,
} from 'recharts';

type Kpis = {
  today_sales: number;
  monthly_sales: number;
  revenue: number;
  orders: number;
  top_products: { id: number; name: string; revenue: number }[];
  inventory_alerts: { variant_id: number; name: string; on_hand: number }[];
  recent_orders: { id: number; number: string; total: number; created_at: string }[];
  series: { date: string; revenue: number }[];
};

export default function DashboardPage() {
  const { data, isLoading } = useQuery<{ data: Kpis }>({
    queryKey: ['dashboard', 'kpis'],
    queryFn: () => api.get('/reports/dashboard').then((r) => r.data),
  });

  const k = data?.data;
  const currency = 'USD';

  if (isLoading) return <div className="text-muted-foreground">Loading…</div>;

  return (
    <div className="space-y-6">
      <h1 className="text-xl font-semibold">Dashboard</h1>

      <div className="grid gap-4 md:grid-cols-4">
        <Card label="Today's sales"   value={money(k?.today_sales ?? 0, currency)} />
        <Card label="Monthly sales"   value={money(k?.monthly_sales ?? 0, currency)} />
        <Card label="Revenue (MTD)"   value={money(k?.revenue ?? 0, currency)} />
        <Card label="Orders (today)"  value={String(k?.orders ?? 0)} />
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <section className="rounded-xl border bg-background p-4 lg:col-span-2">
          <h2 className="mb-3 text-sm font-medium text-muted-foreground">Revenue (last 30 days)</h2>
          <div className="h-64">
            <ResponsiveContainer width="100%" height="100%">
              <LineChart data={k?.series ?? []}>
                <CartesianGrid strokeDasharray="3 3" stroke="rgba(0,0,0,0.06)" />
                <XAxis dataKey="date" />
                <YAxis />
                <Tooltip formatter={(v: number) => money(v, currency)} />
                <Line type="monotone" dataKey="revenue" stroke="hsl(var(--primary))" strokeWidth={2} dot={false} />
              </LineChart>
            </ResponsiveContainer>
          </div>
        </section>

        <section className="rounded-xl border bg-background p-4">
          <h2 className="mb-3 text-sm font-medium text-muted-foreground">Top products</h2>
          <ul className="divide-y">
            {(k?.top_products ?? []).map((p, i) => (
              <li key={p.id} className="flex items-center justify-between py-2 text-sm">
                <span>{i + 1}. {p.name}</span>
                <span className="font-medium">{money(p.revenue, currency)}</span>
              </li>
            ))}
          </ul>
        </section>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <section className="rounded-xl border bg-background p-4">
          <h2 className="mb-3 text-sm font-medium text-muted-foreground">Inventory alerts</h2>
          <ul className="divide-y">
            {(k?.inventory_alerts ?? []).map((a) => (
              <li key={a.variant_id} className="flex items-center justify-between py-2 text-sm">
                <span>{a.name}</span>
                <span className="text-amber-600">Only {a.on_hand} left</span>
              </li>
            ))}
          </ul>
        </section>

        <section className="rounded-xl border bg-background p-4">
          <h2 className="mb-3 text-sm font-medium text-muted-foreground">Recent transactions</h2>
          <ul className="divide-y">
            {(k?.recent_orders ?? []).map((o) => (
              <li key={o.id} className="flex items-center justify-between py-2 text-sm">
                <span>{o.number}</span>
                <span>{money(o.total, currency)}</span>
              </li>
            ))}
          </ul>
        </section>
      </div>
    </div>
  );
}

function Card({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-xl border bg-background p-4">
      <div className="text-xs uppercase tracking-wide text-muted-foreground">{label}</div>
      <div className="mt-1 text-2xl font-semibold">{value}</div>
    </div>
  );
}
