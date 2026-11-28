# GitHub Copilot Instructions: UI/UX Pro Max

Use UI/UX Pro Max reasoning whenever designing, styling, building, reviewing, or refactoring the ShopWise interface.

## Skill routing
- Use `ui-ux-pro-max` for full interface design, product styling, accessibility, responsive layout, color, typography, charts, and interaction decisions.
- Use systematic design tokens instead of ad-hoc values.
- Treat ShopWise as a professional SME finance and inventory dashboard, not a playful consumer app.

## Accessibility by default
- Maintain WCAG AA minimum contrast: 4.5:1 for normal text and 3:1 for large text and UI components.
- Ensure keyboard navigation with visible `:focus-visible` outlines.
- Use semantic HTML before adding ARIA.
- Ensure mobile touch targets are at least 44 by 44 pixels.
- Respect `prefers-reduced-motion`.
- Do not use color as the only way to communicate meaning.

## Responsive and mobile-first
- Test at 375px, 768px, 1024px, and 1440px.
- Avoid fixed widths that cause horizontal overflow.
- Allow headings, chips, badges, tables, and financial values to wrap without clipping.
- Keep important actions reachable with one hand on mobile.

## ShopWise interface direction
- Visual style: Minimalism and Swiss-style clarity for a professional financial product.
- Primary: #0F172A.
- Secondary: #1E3A8A.
- Accent: #A16207.
- Background: #F8FAFC.
- Foreground: #020617.
- Border: #E2E8F0.
- Destructive: #DC2626.
- Prefer clean geometric SVG icons instead of emoji icons in production UI.
- Use subtle hover states between 150ms and 300ms.
- Keep motion purposeful and avoid overshoot on dense data tables.
- Support both light and dark modes.

## Product principles
- Trust and authority first.
- Show real financial context and explain forecasts as estimates.
- Use one obvious primary action per viewport.
- Prioritize legibility, quick scanning, and low cognitive load.
- Preserve entered form data when validation fails.
- Provide clear, specific error messages near the relevant field.
