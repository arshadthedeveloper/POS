<?php

return [
    /*
     * Domain on which tenants are served. Subdomains like "acme.mypos.com"
     * will resolve to a tenant where tenants.subdomain = "acme".
     */
    'central_domain' => env('APP_CENTRAL_DOMAIN', 'mypos.com'),

    /*
     * Host(s) that are NOT tenant-scoped. Requests to these hosts skip the
     * tenant resolver and target the landlord / super-admin context.
     */
    'central_hosts' => array_filter([
        env('APP_ADMIN_HOST', 'admin.mypos.com'),
        env('APP_API_HOST', 'api.mypos.com'),
        'www.' . env('APP_CENTRAL_DOMAIN', 'mypos.com'),
        env('APP_CENTRAL_DOMAIN', 'mypos.com'),
    ]),

    /*
     * Subdomains that cannot be used by tenants.
     */
    'reserved_subdomains' => array_filter(
        explode(',', env('TENANCY_RESERVED_SUBDOMAINS', 'www,api,admin,app,status,mail,cdn,docs,help,blog,partners,dev,staging,internal'))
    ),

    /*
     * Default connection used for tenant queries. Overridden per-request when
     * a tenant has an entry in `tenant_databases`.
     */
    'tenant_connection' => 'tenant',

    /*
     * Connection used for cross-tenant data (tenants, plans, subscriptions,
     * invoices, support tickets, audit log).
     */
    'landlord_connection' => 'landlord',

    /*
     * Subdomain validation rule.
     */
    'subdomain_pattern' => '/^[a-z0-9](?:[a-z0-9-]{1,30}[a-z0-9])?$/',

    /*
     * Cache key used to memoise tenant lookups by host.
     */
    'host_cache_ttl' => 60 * 10, // 10 minutes
];
