import { useQuery } from '@tanstack/react-query';
import { api, type Paginated } from '@/lib/api';
import { money } from '@/lib/cn';

type Order = {
  id: number; number: string; status: string;
  totals: { total: number; currency: string };
  completed_at: string | null; created_at: string;
};

export default function OrdersPage() {
  const { data, isLoading } = useQuery<Paginated<Order>>({
    queryKey: ['orders'],
    queryFn: () => api.get('/orders', { params: { per_page: 25 } }).then((r) => r.data),
  });

  return (
    <div className="space-y-4">
      <h1 className="text-xl font-semibold">Orders</h1>
      <div className="overflow-hidden rounded-xl border bg-background">
        <table className="w-full text-sm">
          <thead className="bg-muted/50 text-left text-xs uppercase tracking-wide text-muted-foreground">
            <tr>
              <th className="px-4 py-2">Number</th>
              <th className="px-4 py-2">Status</th>
              <th className="px-4 py-2">Total</th>
              <th className="px-4 py-2">When</th>
            </tr>
          </thead>
          <tbody className="divide-y">
            {isLoading && (
              <tr><td colSpan={4} className="px-4 py-6 text-center text-muted-foreground">Loading…</td></tr>
            )}
            {data?.data.map((o) => (
              <tr key={o.id} className="hover:bg-muted/30">
                <td className="px-4 py-2 font-medium">{o.number}</td>
                <td className="px-4 py-2">{o.status}</td>
                <td className="px-4 py-2">{money(o.totals.total, o.totals.currency)}</td>
                <td className="px-4 py-2 text-muted-foreground">{new Date(o.completed_at ?? o.created_at).toLocaleString()}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
