# Functional Specification Document (FSD)

> **Project:** [Project Name]  
> **Document:** Functional Specification Document (FSD)  
> **Version:** 0.1 (Draft)  
> **Status:** [Draft | In Review | Approved | Archived]  
> **Owner:** [Author / Name]  
> **Last Updated:** [Date]  
> **Related:** [Link to PRD], [Link to TSD]

---

## 1. Purpose & Scope

This document specifies the exact behavior of each feature: inputs, rules, flows, errors, and testable outcomes. It is the source of truth for implementation and QA.

### Feature Index

| FSD ID | Feature | PRD Requirement | Priority |
|--------|---------|-----------------|----------|
| FS-001 | [Feature name] | PR-001 | P0 |
| FS-002 | [Feature name] | PR-002 | P0 |

---

## 2. Global Rules

### Roles & Permissions

| Capability | [Role A] | [Role B] | [Role C] |
|------------|----------|----------|----------|
| [Action] | [Yes/No] | [Yes/No] | [Yes/No] |

### Cross-Cutting Conventions
- **Dates / times:** [Format, timezone]
- **IDs / references:** [Format]
- **Pagination / sorting:** [Defaults]
- **Concurrency:** [Conflict handling, e.g. stale edit]

### Common Validation
- [Rule applying across features, e.g. email format, max lengths]

---

## 3. Feature Specifications

### FS-001: [Feature Name]

**Related:** PR-001, TR-xxx  
**Actor(s):** [Role / Persona]  
**Preconditions:** [State required before the flow starts]

#### Main Flow
1. [Actor] [does X]
2. System validates [Y] and displays [Z]
3. [Actor] submits [form]
4. System persists [data] and shows [confirmation]

#### Alternate Flows
- **A1:** [Condition] → [Different behavior]

#### Error / Exception Flows
- **E1:** [Failure condition] → [System behavior, user message, recovery]

#### Business Rules
- **BR-001:** [Rule that determines behavior, e.g. "A discount cannot exceed 100%"]
- **BR-002:** [Rule]

#### Fields & Validation

| Field | Type | Required | Validation / Rules | Error Message |
|-------|------|----------|--------------------|---------------|
| [field] | [text/date/number] | [Yes/No] | [Rule] | [Message] |

#### UI States
- **Loading:** [What the user sees]
- **Empty:** [Message / call to action]
- **Error:** [Display and retry path]
- **Success:** [Confirmation and next step]
- **Permissions:** [What is hidden or disabled by role]

#### Side Effects
- [Notifications, emails, webhooks, audit logs, state changes]

#### Acceptance Criteria
- [ ] [Testable outcome]
- [ ] [Testable outcome]

#### Test Scenarios

| TC ID | Given | When | Then |
|-------|-------|------|------|
| TC-001 | [Precondition] | [Action] | [Expected result] |
| TC-002 | [Precondition] | [Action] | [Expected result] |

---

### FS-002: [Feature Name]

**Related:** PR-xxx  
**Actor(s):** [Role / Persona]  
**Preconditions:** [State required]

#### Main Flow
1. [Step]
2. [Step]

#### Alternate Flows
- **A1:** [Condition] → [Behavior]

#### Error / Exception Flows
- **E1:** [Failure] → [Behavior]

#### Business Rules
- **BR-001:** [Rule]

#### Fields & Validation

| Field | Type | Required | Validation / Rules | Error Message |
|-------|------|----------|--------------------|---------------|
| [field] | [type] | [Yes/No] | [Rule] | [Message] |

#### UI States
- **Loading:** [State]
- **Empty:** [State]
- **Error:** [State]
- **Success:** [State]

#### Side Effects
- [Effects]

#### Acceptance Criteria
- [ ] [Outcome]

#### Test Scenarios

| TC ID | Given | When | Then |
|-------|-------|------|------|
| TC-003 | [Precondition] | [Action] | [Expected result] |

---

## 4. State Transitions

[If entities have statuses, describe the allowed transitions and who can trigger them.]

| Entity | From State | To State | Trigger | Allowed Role |
|--------|------------|----------|---------|--------------|
| [Entity] | [State A] | [State B] | [Action] | [Role] |

---

## 5. Traceability Matrix

| PRD Requirement | FSD Feature | Test Scenarios |
|-----------------|-------------|----------------|
| PR-001 | FS-001 | TC-001, TC-002 |
| PR-002 | FS-002 | TC-003 |

---

## 6. Assumptions & Open Questions

- [ ] [Question] — Owner: [Name], Needed by: [Date]

---

## Appendix

### Glossary
- **[Term]:** [Definition]

### Changelog
| Date | Version | Changes | Author |
|------|---------|---------|--------|
| [Date] | 0.1 | Initial draft | [Name] |
