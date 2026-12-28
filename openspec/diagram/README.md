# Diagrams

All diagrams are written in [Mermaid](https://mermaid.js.org), so GitHub draws them right in the page and anyone can edit them as text in a pull request. If you change how data moves, how a screen works or how the app is deployed, update the matching file.

| File | Diagram types | Shows |
|---|---|---|
| [system-context.md](system-context.md) | C4 level 1 (context), C4 level 2 (containers) | Who uses the system, and its parts: browser, PHP app, database, files |
| [architecture.md](architecture.md) | Component / request pipeline, target architectures | How a request flows through routes, filters, controllers and models; the .NET, cloud and AI plans |
| [data-flow.md](data-flow.md) | Data flow diagram (DFD) levels 0 and 1, demo data flow | Where data comes from, which process changes it, and which tables store it |
| [data-model.md](data-model.md) | Entity-relationship (ER) | Tables, keys and the relationships the code relies on |
| [class-diagram.md](class-diagram.md) | UML class diagram | Controllers, filters and models, and their main methods |
| [sequences.md](sequences.md) | UML sequence diagrams | Sign in, sign out, report export, AJAX lists with permission checks, API sign-in, product search by meaning |
| [order-flow.md](order-flow.md) | UML sequence diagram | Creating an order: prices from the database, stock check, one transaction |
| [workflows.md](workflows.md) | Swimlane workflow, state diagrams, flowcharts, user journey | Sales workflow, order and stock lifecycles, permission checks, first run, a student's first hour, contributing |
| [use-cases.md](use-cases.md) | Use case diagram | What administrators, staff and viewers can do |
| [deployment.md](deployment.md) | Deployment diagram | Local development and a small production server |
| [stage-roadmap.md](stage-roadmap.md) | Roadmap flow, Gantt chart | The modernization stages and timeline |
