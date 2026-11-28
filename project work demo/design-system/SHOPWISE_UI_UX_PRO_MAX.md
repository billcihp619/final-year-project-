# ShopWise UI/UX Pro Max Design System

Generated with UI/UX Pro Max for an SME working-capital, finance, inventory, inflation and mobile dashboard product.

## Design dials
- Variance: 6/10, balanced and modern.
- Motion: 7/10, standard but expressive.
- Density: 7/10, dashboard-oriented.

## Recommended pattern
- Trust and Authority with a clear conversion path.
- Lead with mission and credibility.
- Present proof, system status and financial summaries early.
- Keep primary actions visible and low-friction.

## Visual style
- Minimalism and Swiss-style clarity.
- Clean, spacious, functional, high-contrast and grid-based.
- Suitable for enterprise tools, dashboards, documentation and professional financial products.
- Light and dark mode supported.

## Color tokens
```css
:root {
  --color-primary: #0F172A;
  --color-on-primary: #FFFFFF;
  --color-secondary: #1E3A8A;
  --color-on-secondary: #FFFFFF;
  --color-accent: #A16207;
  --color-on-accent: #FFFFFF;
  --color-background: #F8FAFC;
  --color-foreground: #020617;
  --color-card: #FFFFFF;
  --color-card-foreground: #020617;
  --color-muted: #E8ECF1;
  --color-muted-foreground: #475569;
  --color-border: #E2E8F0;
  --color-destructive: #DC2626;
  --color-on-destructive: #FFFFFF;
  --color-ring: #0F172A;
}
```

## Typography
- Heading: IBM Plex Sans.
- Body: IBM Plex Sans.
- Mood: financial, trustworthy, professional, corporate and serious.
- Use a system-font fallback when the external font is unavailable.

## Motion
- Use subtle hover feedback lasting 200 to 250 milliseconds.
- Use staggered card entrance only for summary cards and visual grids.
- Do not use overshoot animations on data tables.
- Skip non-essential motion when `prefers-reduced-motion: reduce` is active.

## Anti-patterns to avoid
- Playful visual language in financial workflows.
- Poor security feedback.
- Purple-pink AI gradients as the main banking identity.
- Emoji as final production icons.
- Dense tables that clip text or hide keyboard focus.

## Delivery checklist
- [ ] Use SVG icons from a consistent family.
- [ ] Add `cursor: pointer` to clickable controls.
- [ ] Keep hover transitions between 150 and 300 milliseconds.
- [ ] Maintain at least 4.5:1 text contrast in light mode.
- [ ] Keep keyboard focus clearly visible.
- [ ] Respect reduced-motion preferences.
- [ ] Test at 375px, 768px, 1024px and 1440px.
- [ ] Verify chips, badges and financial values reflow without clipping.
