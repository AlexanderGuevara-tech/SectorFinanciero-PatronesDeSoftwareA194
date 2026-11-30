# Informe final (Word) — patrones de diseño y cumplimiento de objetivos
Generate the final report in Spanish following the structure/style of `DOCUMENTACIÓN - ENTREGABLES/Semana 11 - Parcial N2.docx`,
covering every design pattern applied in banco_core with a PNG UML diagram and code summary, plus objectives fulfillment and one integrated UML.

## Specs
- S1 (user, verbatim): "en el folder Documentacion, esta el ultimo que dice Semana 11, necesito hacer un informe final con el mismo patron de ese informe, agregando todos los patrones que aplicamos cada uno de ellos con su diagrama uml en png y un resumen del codigo aplicado, adicional al final un resumen explicando como cumplimos todos los objetivos y un diagrama uml final integrado con todos los existentes en formato .docs"
- S2 Same pattern as Semana 11: replicate its section order, heading style, cover/intro, per-pattern layout (summary, code excerpt with path, UML, explanation of relationships) and fonts as closely as python-docx allows.
- S3 Every pattern actually present in the code base (evidence-based; do not invent): creational (e.g. Singleton, Factory Method / Abstract Factory, Builder), structural (Composite, Decorator, Facade, Flyweight, Proxy, Adapter/ports if present), behavioral (Strategy, Command, Chain of Responsibility, Template Method, Observer, Specification if present) — each with: short executive summary, where it is (paths), a short real code excerpt, and a PNG UML class diagram embedded in the document. Patterns judged partial must be described honestly as partial.
- S4 Final section: how each project objective was fulfilled (objectives from `Objetivos - Semana 2.docx` and the Semana 1 document), including the recent modules: fraud detection, customer transfers, KYC and AML; state honestly what is simulated or pending.
- S5 Final integrated UML diagram (PNG, embedded) showing the main classes of all patterns and how they connect (layers: Domain, Application, Infrastructure, Http).
- S6 Output: `DOCUMENTACIÓN - ENTREGABLES/Informe Final.docx`; PNG diagrams also saved in `DOCUMENTACIÓN - ENTREGABLES/diagramas-informe-final/`. Do not modify existing documents.

## Tasks
- T1 S1-S6 build diagrams and docx — worker — commit: not requested

## Log
- L1 (user, verbatim): see S1.
- L2 parent decisions: output name `Informe Final.docx`; tooling (python-docx, PlantUML jar) installed only in a temp venv/dir, not in the project.
