# Multi-tenant Document Validation

Requires PHP 8.5+ with `mbstring`; it does not run on 8.4 or older. There are no other
runtime dependencies, and PHPUnit is used only for the tests.

PHP 8.5 is a deliberate choice: it has had a year of bug-fix releases, while 8.6 came out
only in November 2026. The code uses `readonly class` (8.2), `#[\Override]` (8.3),
`mb_trim()` and `array_any()` (8.4), and `#[\NoDiscard]` (8.5).

```bash
composer install
vendor/bin/phpunit
php examples/integration.php    # integration demo
```

## Design reasoning

**Structure and contracts.** The component is one small feature, so folders group classes
by their role: `Contracts`, `Rules`, `Providers`, `Services`, `ValueObjects` and
`Exceptions`. There are two interfaces, one for each thing that is expected to change.
`ValidationRule` is a single check, so a new rule is a new class. `TenantRuleProvider`
answers which rules apply to a tenant, so rules can later come from a database or a config
file. `DocumentValidator` knows these interfaces but no concrete rule or provider, so
neither change touches it. It runs every rule and collects all errors, so the uploader can
fix everything at once. An unknown tenant raises an exception instead of passing with no
rules.

**Naming.** Names say what a class does. Rules are named after what they check
(`MaxDocumentSizeRule`, `ProhibitedWordsRule`). `InMemoryTenantRuleProvider` is the
interface name plus where the rules are kept, which leaves room for a
`DatabaseTenantRuleProvider`. It is a provider and not a repository because the validator
only reads rules and never saves them.
`Providers` holds the implementations of `TenantRuleProvider`: each one provides a tenant's
rules from a different source. These are not Laravel service providers, which register
services in the framework.
`Services` holds classes that coordinate work and keep no data of their own. For now that is
only `DocumentValidator`, which gets the tenant's rules, runs them and combines the results.

**Abstract and readonly classes.** `EntityId` is the only abstract class. It holds the
non-blank check shared by `DocumentId` and `TenantId`, which are separate types so that
swapping them is a `TypeError`. Rules share an interface and not a base class, because they
have a method signature in common but no logic. Value objects, rules and the validator are
`readonly`: a document cannot change while it is being checked, a result cannot change
after it is returned, and one rule can safely be shared by several tenants.
`InMemoryTenantRuleProvider` is not `readonly`, because `register()` adds tenants to it.
