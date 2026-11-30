## Dependency Guidelines

These recommendations describe which component should call which directly. They are documentation only: the package does not validate or enforce them, and they are not a required call sequence.

| Caller | Action | Task | Business | Integration | Boundary | Model / DB |
| --- | --- | --- | --- | --- | --- | --- |
| Action | Same module | Same module | Allowed | Allowed | Allowed | Allowed |
| Task | Discouraged | Same module | Allowed | Allowed | Allowed | Allowed |
| Business | Discouraged | Discouraged | Discouraged | Allowed | Allowed | Allowed |
| Integration | Discouraged | Discouraged | Discouraged | Discouraged | Discouraged | Integration needs only |
| Boundary | Own module | Own module | Own module | Discouraged | Discouraged | Own module |

- "Same module" applies to internal Actions, Tasks, Business services and models.
- Integration dependencies should respect module ownership or explicitly public contracts.
- A Boundary dependency means the other module's public Boundary service.
- Avoid circular dependencies, including indirect cycles across modules.
- Pass Data and Context objects explicitly where they help.

### Validation and Authorization

Validate input where it arrives, usually in a FormRequest, before it reaches an Action. Business validation and authorization may live in Actions, Tasks or Services. Use Laravel's validation, authorization and exceptions: the package adds no validation API, result wrapper or required return type.

:::info Modules are optional
"Module" here means any folder of related code you choose. The package does not require a modules package; generators accept a `--path` for any PSR-4 folder.
:::
