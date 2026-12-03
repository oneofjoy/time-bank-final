# DESIGN.md — TimeBank Landing Page

## 1. Creative direction

**Cold + Warm. Spacious. Community-first.**

TimeBank pairs a cool, calm learning canvas with warm accents that make earning Time Credits and sharing skills feel cheerful. Ice Blue and Dark Blue form the base of the page. Cobalt marks primary actions. Honey Yellow highlights credits and achievements, and Coral brings energy to illustrations and geometric details. Use whitespace, clear type hierarchy, and one focal point per section.

The landing page uses original retro anime-style illustrations in the existing artwork slots. The dashboard illustration depicts planned tools. Keep the TimeBank logo system and the two existing font families as the visual foundation.

## 2. Color palette

The **Cold + Warm** palette is mapped through `css/tokens.css` and the shared Tailwind utilities. Use tinted surfaces to distinguish adjacent sections while keeping the same palette.

| Name | Hex | Role |
| --- | --- | --- |
| Paper Canvas (Ice Blue) | `#EEF7FC` | Main page background, including behind the floating navbar |
| Action Cobalt (Cobalt Blue) | `#1B54B8` | Primary learning actions such as Find a Learning Session |
| Honey Yellow | `#FFD478` | Time Credit bar background and achievement badge accents |
| Coral | `#EC7958` | Accents in illustrations and small geometric shapes |
| Dark Blue | `#173249` | Headlines, body copy, and text on the Time Credit bar |
| Soft Blue | `#E4F0F8` | How It Works section background and soft component surfaces |
| Cool Blue | `#DCECF8` | Your TimeBank Experience section background |
| Warm Cream | `#FFF6E4` | Two Ways to Participate section background |

Use White (`#FFFFFF`) for primary button labels on Action Cobalt and for neutral surfaces such as the navbar, cards, and footer. Use Dark Blue on Ice Blue, White, and Honey Yellow. Keep Coral in decorative details and use text, focus indicators, or underlines to communicate interface states.

## 3. Typography and text layout

Use **Plus Jakarta Sans** for headlines and **DM Sans** for body copy and UI. Both fonts are local WOFF2 files in `Assets/Fonts/`. `css/typography/typography.css` defines their weights, fallbacks, `font-display: swap`, and the type presets.

### Type roles and shared presets

| Class | Use | Mobile | Tablet | Desktop | Weight / line-height |
| --- | --- | --- | --- | --- | --- |
| `.headline-1` | Main page title | 40–48px | 52–64px | 72–74px | 800 / 1.08 |
| `.headline-2` | Section title | 30–36px | 36–44px | 44–52px | 800 / 1.15 |
| `.headline-3` | Card, step, or feature title | 20px | 22px | 22–24px | 700 / 1.30 |
| `.subheadline` | Short explanation or promise directly below a title | 18px | 18px | 20px | 400 / 1.60 |
| `.crosshead` | In-copy subheading or FAQ question | 18px | 18px | 18px | 700 / 1.40 |
| `.bodycopy` | Main paragraphs and answers | 16px | 16px | 16px | 400 / 1.65 |
| `.bodycopy-small` | Secondary details such as duration, credit cost, or registration status | 14px | 14px | 14px | 400 / 1.65 |
| `.eyebrow` | Short topic or category immediately above its title | 12px | 12px | 12px | 700 / 1.40 |
| `.caption` | Brief note attached to a specific control or item | 12px | 12px | 12px | 400 / 1.40 |
| `.label` | Navigation and interface labels | 15px | 15px | 15px | 600 / 1.40 |

The headline sizes use responsive `clamp()` values with breakpoints at `40rem` and `64rem`. Headline tracking is `-0.03em`. Eyebrows use uppercase text and `0.12em` tracking. Paragraphs use a maximum measure of `60ch`.

Keep the HTML heading order semantic. The Hero supplies the `h1`, section titles use `h2`, and card and feature titles use `h3`. An eyebrow uses a paragraph as a visual label. FAQ questions remain native `summary` elements styled with `.crosshead`.

### Spacing and proximity

Place an eyebrow directly above its title. Keep that pair tighter than the space below the title. Treat a title and its subheadline as an introduction. Give the next paragraph, list, or action more breathing room when it starts a new group. Keep short notes close to the item they describe. For a new caption attached to body copy, start with a 4–8px gap and adjust after checking the text at narrow widths. [Nielsen Norman Group on the proximity principle](https://www.nngroup.com/articles/gestalt-proximity/)

The shared `.section-copy` gap is 16px, 24px from `64rem`, and 12px on phones narrower than `40rem` and shorter than `42rem`. In earlier design edits, one spacing point meant one `--space-1` step, or 4px at a 16px root. Font-size edits were specified separately in CSS pixels. Apply local changes in the section stylesheet using the shared tokens and, where needed, a targeted `margin-block-start` adjustment.

Account form field hints use `.caption` at a 4px gap below the input. [auth.css](Pages/Auth/auth.css)

### Current spacing by section

Values describe the space between element boxes at a 16px root. For rows with three values, the order is compact phone / mobile or tablet / desktop.

| Section | Current type and layout details | Source |
| --- | --- | --- |
| Hero | Eyebrow to headline is 4 / 8 / 16px. Headline to subheadline is 16 / 20 / 28px. The heading uses balanced wrapping. | [hero.css](Pages/Home/Sections/Hero/hero.css) |
| About | Headline to subheadline is 8 / 12 / 20px. Subheadline to body copy is 16 / 20 / 28px. The subheadline is 19px on mobile and tablet and 21px on desktop, at weight 600. The copy block caps at `50ch`. | [about.css](Pages/Home/Sections/About/about.css) |
| Explore Skills | Section headline to subheadline is 8 / 12 / 20px. On both cards, the eyebrow is 13.5px, its gap to the title is 5.2px, and the title-to-metadata gap is 10.5px. | [explore.css](Pages/Home/Sections/Explore/explore.css) |
| How It Works | The credit rule sits 12px below the section headline. Each step title sits 4px above its description, which caps at `34ch`. | [how-it-works.css](Pages/Home/Sections/HowItWorks/how-it-works.css) |
| Two Ways to Participate | Headline to subheadline is 12px. Card title to body copy is 8px, and card rows use a 12px gap. The lead caps at `46ch` and card descriptions cap at `34ch`. On phones, the link gets its own row across the card. | [participation.css](Pages/Home/Sections/Participation/participation.css) |
| TimeBank Experience | Headline to subheadline is 12px. Subheadline to feature list is 16px. Feature title to body copy is 4px. The lead caps at `38ch` and descriptions cap at `40ch`. | [experience.css](Pages/Home/Sections/Experience/experience.css) |
| FAQ | Headline to accordion is 16px on compact phones and 32px otherwise. Answers align with the question text and cap at `52ch`, with space for the icon column. | [faq.css](Pages/Home/Sections/FAQ/faq.css) |
| Get Started | Headline to subheadline is 12px. Intro to action group is 24px. The registration status sits 8px below the actions. The title and lead cap at `20ch` and `39ch` respectively. | [cta.css](Pages/Home/Sections/CTA/cta.css), [cta.html](Pages/Home/Sections/CTA/cta.html) |

### Reading and wrapping

- Make each heading specific enough to scan on its own. Use the subheadline for one supporting idea and keep each body paragraph centered on a single subject. [Nielsen Norman Group on how people read on the web](https://www.nngroup.com/articles/how-users-read-on-the-web/)
- Use the `60ch` shared paragraph cap as a starting width. Narrow it in cards, feature lists, and FAQ answers where shorter lines help readers find the next line. Check breaks in the actual font, especially where a credit amount, unit, or short trailing word wraps. [W3C guidance on visual presentation](https://www.w3.org/WAI/WCAG22/Understanding/visual-presentation.html)
- Use `text-balance` for short headings and centered lead text where it improves line breaks. Use `text-pretty` where it helps longer copy. Let text wrap and sections grow on narrow screens or when readers enlarge the text. [W3C guidance on resizing text](https://www.w3.org/WAI/WCAG22/Understanding/resize-text.html)

## 4. Layout and section sizing

- Keep section backgrounds full width. Align content inside `.site-container`, which has a maximum width of `77.5rem` (1240px). Use Ice Blue as the Hero base and keep the translucent mesh confined to Hero so the background stays continuous around the floating navbar.
- Blend each section into the next surface near its lower edge. Fade the decorative layers, including the Hero shader, near those edges.
- Each landing section has a minimum block size of `100svh`. On short phones, at larger text sizes, or after expanding an FAQ answer, a section may grow to keep its contents visible.
- `--section-padding` normally scales from 32 to 48px with viewport height. In viewports narrower than `40rem` and shorter than `42rem`, the small-screen section rules tighten the padding and group gaps.
- The fixed navbar sits above the sections. Section content has top clearance equal to the navbar inset and height plus the usual section padding. When the navbar hides, the inner container shifts up by half the navbar offset to center it vertically. Section boundaries and anchor positions stay stable.
- Section links land at the top edge of the viewport so the selected section supplies the visible background. The footer follows the last section and sizes to its own content.
- Use clipped arcs, rings, and angled shapes at section edges to make each transition visible mid-scroll. The two decorative layers move at different rates as the section passes through the viewport. Keep headings, illustrations, and controls anchored to the section layout. Reduce the travel on phones and keep both layers still when reduced motion is enabled.
- When most of a landing section comes into view, its background motifs drift and the angular motifs turn. The motion settles in 3.8 seconds and replays when the section comes back into view. These motions combine with scroll parallax and respect reduced motion.

| Viewport width | Horizontal gutters | Layout |
| --- | --- | --- |
| Below `40rem` (640px) | 20–24px | Stacked sections and card groups |
| `40rem` to below `64rem` | 32px | Two-column card groups and an Experience split. Hero and About split from `48rem` |
| `64rem` (1024px) and up | 48–64px | Desktop navbar and editorial splits. Grid gaps are 32–48px and split gaps are 56–80px |

## 5. Page flow and sections

**Navbar → Hero → About → How It Works → Explore Skills → Two Ways to Participate → Your TimeBank Experience → FAQ → Get Started → Footer.**

| Section | Design treatment |
| --- | --- |
| Hero (`#hero`) | “Trade skills” and “Learn together” on two lines, with an eyebrow, short intro, Explore Skills, and How It Works. Use Dark Blue copy over a muted Ice Blue mesh with blue, Coral, and Honey Yellow tints. Keep the Action Cobalt button and Dark Blue artwork frame. The WebGL mesh pauses outside Hero and in hidden tabs. Reduced motion shows a still frame. A static CSS gradient covers browsers without WebGL. Text comes first when stacked. |
| About (`#about`) | “About TimeBank” introduces the community in a short editorial split on White, with Coral shapes near the edges. The illustration zooms gently and returns to its original scale once, when it first enters view. The frame and copy stay in place. Reduced motion keeps the illustration still. Copy comes first in the markup and on smaller screens. |
| How It Works (`#how-it-works`) | Show numbered Teach, Earn, Learn steps on Soft Blue. Use a Honey Yellow Time Credit bar with Dark Blue text. The rule reads “1 Time Credit per hour · 0.5 Time Credits per 30 minutes.” The steps stack on small screens and share a horizontal connector from `48rem`. |
| Explore Skills (`#explore-preview`) | Show two Ice Blue sample cards for Web Development Basics (60 minutes, 1 Time Credit) and Everyday English (30 minutes, 0.5 Time Credits) on White. Use a thumbnail beside the copy on phones and art above the copy in the two-column layout. The Coral heading accent draws in once, and each picture zooms out gently when first visible. Each card opens a short class summary with the duration and credit cost. Use a clear card focus ring and return focus to the card when its dialog closes. Reduced motion keeps the heading accent, pictures, and dialog still. Explore All Skills is disabled with a status note. |
| Two Ways to Participate (`#participate`) | Set light panels with Dark Blue text on Warm Cream. Add Coral details within their illustrations. Link learning to Explore Skills and teaching to How It Works. A member can do both with one account. |
| Your TimeBank Experience (`#experience`) | Show Booking, Session management, and Time Wallet as planned tools beside a decorative dashboard preview. Use Cool Blue for the section, White for the preview surface, and Honey Yellow with Dark Blue text for any displayed Time Credit balance. Keep the preview compact when stacked on a phone. |
| FAQ (`#faq`) | Use four questions in a narrow, native accordion on White. Apply the crosshead preset to the summaries. The active question uses Cobalt, and its icon transitions between plus and minus. Animate the answer height and opacity where supported. Reduced motion applies each state immediately. |
| Get Started (`#get-started`) | Center “Share a skill with your community.” and both actions on Warm Cream. Highlight “your community” and focus outlines in Cobalt. The Explore Skills action returns to the sample classes. Join TimeBank opens the registration form preview. The Explore Skills arrow animates on its first entry and stays still with reduced motion. |

The Ice Blue footer follows the Warm Cream Get Started section. Group the TimeBank primary logo and tagline on one side and the section links on the other. Stack these groups on narrow screens.

## 6. Navbar, footer, and components

### Navbar

- Center the rounded White surface within the page gutters. Group the desktop links on Ice Blue and use Cool Blue with a Cobalt underline for the current link. Place the Ice Blue Log In and Action Cobalt Get Started to the right. Log In opens the account form preview. The bar height is 72px with a 12px top inset on mobile and tablet, and 84px with a 16px top inset from `64rem`.
- Smaller screens show the logomark and a Menu control with a 48px minimum height. The control reads Close when expanded. The dropdown shares the navbar's width, can scroll within the viewport, and uses a divider between section links and account actions. Its short entrance animation respects reduced motion.
- Keep the navbar at the top on load. A 12px scroll threshold filters small movements. On downward scroll, the navbar translates up and fades. On upward scroll, it returns to the same inset. The transform lasts 280ms and the fade lasts 220ms. Reduced motion applies the state immediately.
- Keep the menu visible while open and the navbar visible while it has visible keyboard focus. Draw a Cobalt squiggly underline under the active link and slide it between visible labels as `aria-current` changes. Reduced motion moves the underline immediately. Keep visible focus rings, Escape dismissal, and focus return to the toggle.

### Footer

- Use Dark Blue text on Ice Blue. Keep footer navigation in two columns below `64rem` and let links share a row on larger screens. Give each link a minimum height of 44px.
- Add a divider above the bottom row, with copyright on the left and a Cobalt Back to top link on the right. The link returns to `#hero`.

### Component treatments

| Component | Design treatment |
| --- | --- |
| Primary action | Action Cobalt fill, White text, 48px minimum height, and 14px radius |
| Secondary action | Transparent surface with an Action Cobalt outline and label. Use a subdued treatment and nearby status text when an action is unavailable |
| Time Credit bar | Honey Yellow fill with Dark Blue text. Keep the amount and unit together where space allows |
| Achievement badge | Honey Yellow accent with a readable Dark Blue label where a badge includes text |
| Illustration accents | Coral on small shapes or illustration details, with Ice Blue or White around the artwork |
| Cards and panels | White or Ice Blue surfaces with Dark Blue copy, generally 20px radius and 24–32px padding, with compact variants on phones |
| Skill metadata | A single supporting line for duration and credit cost where space permits |
| Dividers and focus | Subtle Dark Blue dividers, active underlines, and a visible 2px Action Cobalt focus outline on light surfaces |

Keep headings, labels, and controls as live HTML. Prefer the existing utilities and scoped CSS for simple treatments. Use the design tokens for changes shared across components.

### Account pages

- Center a translucent Warm Cream form panel with White inputs over a Fluid Field background that blends slate blue and muted Coral. Use a light backdrop blur on the panel so the shader colors show through while the text remains legible. Use Dark Blue for copy, Cobalt for actions and focus outlines, and a soft Honey Yellow tint for the preview notice. The shader pauses when the tab is hidden. Reduced motion holds a still frame. The CSS backdrop covers browsers without WebGL.
- Log In accepts an email address or username and a password. Register asks for full name, username, email address, password, and confirmation. Stack the fields on phones and pair the related fields from `40rem`. Both pages validate sample entries locally and link to each other and the home page.

## 7. Assets and style sources

- Store local image and font assets under `Assets/`. Use `Assets/Logo/timebank-logomark.png` in the navbar and Register header, `Assets/Logo/timebank-wordmark-color.png` without a backing surface in the Login header, `Assets/Logo/timebank-primary-logo.png` in the footer, and `Assets/Logo/favicon.svg` as the favicon. Retain the font license files alongside the fonts.
- Keep the illustration frames at their responsive aspect ratios. Decorative artwork uses empty alt text where the surrounding copy conveys the relevant content.
- Use `css/tokens.css` for colors, spacing, and layout values, `css/typography/typography.css` for type, and the section's own stylesheet for local layout. `css/tailwind.css` composes these styles. The CLI writes the compiled `css/site.css`.

## 8. Responsive and visual QA

Check narrow phones around 320×568 and 390×844, tablet widths around 768px, and desktop widths at 1024px and above. Include a short desktop viewport and a zoomed view when changing layout or type.

- Check that a section fills the viewport when its content fits and that longer content expands without cropping.
- Check the background around the Hero and around section anchors with the navbar both visible and hidden. Verify that section geometry stays stable when the navbar moves.
- Scroll across section boundaries in both directions and check that the decorations stay at the edges and remain static in reduced motion.
- Check headings, body text, and card metadata for wrapping, readable contrast, and unclipped focus. Confirm that the FAQ, keyboard navigation, and reduced motion still work.
- For type adjustments, check the eyebrow, heading, supporting copy, and note together at narrow and wide widths. Test browser zoom through 200% and check that headings, answers, and control labels remain readable and usable. [W3C guidance on resizing text](https://www.w3.org/WAI/WCAG22/Understanding/resize-text.html)
- Test user spacing overrides for line height at `1.5×`, spacing after paragraphs at `2×` the font size, tracking at `0.12em`, and word spacing at `0.16em`. Check for clipped text, overlap, and covered controls. These are test settings for user overrides. [W3C guidance on text spacing](https://www.w3.org/WAI/WCAG22/Understanding/text-spacing.html)
- Verify that the enabled actions reach real anchors. Keep sample skills, planned dashboard features, and unavailable account or catalog actions clearly identified.
