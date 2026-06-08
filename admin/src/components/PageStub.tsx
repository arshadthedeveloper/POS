import type { ReactNode } from 'react';

export function PageStub({ title, description, children }: { title: string; description?: string; children?: ReactNode }) {
  return (
    <div className="space-y-4">
      <header>
        <h1 className="text-xl font-semibold">{title}</h1>
        {description && <p className="text-sm text-muted-foreground">{description}</p>}
      </header>
      <div className="rounded-xl border bg-background p-6 text-sm text-muted-foreground">
        {children ?? (
          <>
            Phase-1 build target. See <code className="rounded bg-muted px-1">docs/09-roadmap-and-mvp.md</code> for scope
            and the corresponding module under <code className="rounded bg-muted px-1">backend/app/Modules/</code> for
            the API contract.
          </>
        )}
      </div>
    </div>
  );
}
