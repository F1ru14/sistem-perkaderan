# Design Document (DESIGN)

> **Project:** [Project Name]  
> **Document:** Design Document (UI/UX)  
> **Version:** 0.1 (Draft)  
> **Status:** [Draft | In Review | Approved | Archived]  
> **Owner:** [Designer / Name]  
> **Last Updated:** [Date]  
> **Related:** [Link to PRD], [Link to FSD], [Link to TSD]

---

## 1. Summary & Design Goals

**Overview:**  
[1-2 sentences describing the intended experience and visual direction.]

**Requirements Covered:** [PR-001, PR-002, ...]

**Design Goals**
- [e.g. "Make the core action reachable in one screen", "Feel calm and trustworthy"]
- [Goal]

**Constraints & Non-Goals**
- [Brand guidelines, existing design system, platform limits, timeline]
- [What this design intentionally does not address]

---

## 2. Design Principles

- **[Principle]:** [What it means in practice, e.g. "Progressive disclosure — show only what the current step needs"]
- **[Principle]:** [What it means in practice]
- **[Principle]:** [What it means in practice]

---

## 3. Users & Context

| Persona | Key Needs | Usage Context | Design Implications |
|---------|-----------|---------------|---------------------|
| [Persona A] | [What they need from the UI] | [Device, setting, frequency] | [How the design responds] |
| [Persona B] | [Needs] | [Context] | [Implication] |

---

## 4. Information Architecture & User Flows

### Site Map / Navigation
- [Top-level area] → [Sub-area] → [Screen]
- [Top-level area] → [Sub-area]

### Primary Flows
1. **[Flow name]:** [Entry point] → [Step] → [Step] → [Success state]
2. **[Flow name]:** [Entry point] → [Step] → [Success state]

[Link to flow diagrams / Figma flow pages.]

---

## 5. Screens & Layouts

| Screen ID | Screen | Purpose | Key Elements | States Covered | Link |
|-----------|--------|---------|--------------|----------------|------|
| S-001 | [Screen name] | [What the user does here] | [Main components] | [Default, loading, empty, error] | [Figma link] |
| S-002 | [Screen name] | [Purpose] | [Main components] | [States] | [Link] |

### Layout Notes
- **Grid:** [Columns, gutters, margins per breakpoint]
- **Hierarchy:** [Primary focus per screen, content priority]
- **Spacing rhythm:** [Base unit, e.g. 4px/8px scale]

---

## 6. Design System

### Color Tokens

| Token | Value | Usage |
|-------|-------|-------|
| `color-bg` | `[#hex]` | [Where used] |
| `color-surface` | `[#hex]` | [Where used] |
| `color-text` | `[#hex]` | [Where used] |
| `color-primary` | `[#hex]` | [Where used] |
| `color-danger` | `[#hex]` | [Where used] |

- **Themes:** [Light / dark / high contrast support]
- **Contrast rule:** [Minimum ratios, e.g. WCAG AA 4.5:1 for text]

### Typography

| Style | Font | Size / Line Height | Weight | Usage |
|-------|------|--------------------|--------|-------|
| Display | [Font] | [px / px] | [Weight] | [Usage] |
| Heading | [Font] | [px / px] | [Weight] | [Usage] |
| Body | [Font] | [px / px] | [Weight] | [Usage] |
| Caption | [Font] | [px / px] | [Weight] | [Usage] |

### Spacing, Radius & Elevation
- **Spacing scale:** [e.g. 4, 8, 12, 16, 24, 32, 48]
- **Radius:** [Values and usage]
- **Elevation / shadows:** [Levels and usage]
- **Icons:** [Icon set, sizes, stroke style]

---

## 7. Components

| Component | Purpose | Variants | States | Notes |
|-----------|---------|----------|--------|-------|
| [Button] | [Purpose] | [Primary, secondary, ghost] | [Default, hover, focus, active, disabled, loading] | [Rules] |
| [Input] | [Purpose] | [Text, password, search] | [Default, focus, error, disabled] | [Rules] |
| [Component] | [Purpose] | [Variants] | [States] | [Notes] |

- **Component ownership:** [Link to component library / Storybook]
- **Reuse rule:** [Prefer existing components; document new ones with rationale]

---

## 8. Interaction & Motion

| Interaction | Trigger | Behavior | Feedback | Duration / Easing |
|-------------|---------|----------|----------|-------------------|
| [Interaction] | [Trigger] | [What happens] | [Visual/system response] | [e.g. 150ms ease-out] |

- **Loading feedback:** [Skeletons, spinners, optimistic UI, thresholds]
- **Transitions:** [Page, modal, drawer patterns]
- **Reduced motion:** [What is disabled or simplified]

---

## 9. Content & Voice

- **Voice / tone:** [3-4 adjectives and when they shift]
- **Labels & actions:** [Verb-first, sentence case, etc.]
- **Error messages:** [Structure: what happened + how to fix]
- **Empty states:** [Message + single clear action]
- **Localization:** [Supported languages, string length allowances, RTL]

---

## 10. Accessibility

- **Target standard:** [e.g. WCAG 2.1 AA]
- **Keyboard:** [Tab order, shortcuts, traps to avoid]
- **Focus:** [Visible focus style, focus management on route/modal change]
- **Screen readers:** [Landmarks, labels, live regions, alt text rules]
- **Color independence:** [Status never conveyed by color alone]
- **Targets:** [Minimum touch target size, e.g. 44×44px]

---

## 11. Responsive & Platform

| Breakpoint | Width | Layout | Notes |
|------------|-------|--------|-------|
| Mobile | [< 640px] | [Single column] | [Rules] |
| Tablet | [640–1024px] | [Two column] | [Rules] |
| Desktop | [> 1024px] | [Full layout] | [Rules] |

- **Platform differences:** [Web / iOS / Android behavior if applicable]
- **Content priority when space shrinks:** [What collapses or hides]

---

## 12. Assets & Handoff

- **Source files:** [Figma / Sketch links per screen]
- **Export rules:** [Formats, scales, naming]
- **Prototype:** [Link]
- **Design review / sign-off:** [Who approves, how feedback is tracked]

---

## 13. Key Decisions & Open Questions

### Design Decisions

| ID | Decision | Alternatives Considered | Rationale |
|----|----------|-------------------------|-----------|
| DD-001 | [Choice] | [Other option] | [Why this wins] |
| DD-002 | [Choice] | [Other option] | [Why this wins] |

### Open Questions
- [ ] [Question] — Owner: [Name], Needed by: [Date]

---

## 14. Traceability

| PRD Requirement | Design Section / Decision | FSD Feature |
|-----------------|---------------------------|-------------|
| PR-001 | S-001, DD-001 | FS-001 |
| PR-002 | S-002 | FS-002 |

---

## Appendix

### References
- [PRD], [FSD], [TSD], [Figma], [Brand guidelines]

### Glossary
- **[Term]:** [Definition]

### Changelog
| Date | Version | Changes | Author |
|------|---------|---------|--------|
| [Date] | 0.1 | Initial draft | [Name] |
