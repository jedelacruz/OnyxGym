---
name: Performance Dark
colors:
  surface: '#131313'
  surface-dim: '#131313'
  surface-bright: '#393939'
  surface-container-lowest: '#0e0e0e'
  surface-container-low: '#1c1b1b'
  surface-container: '#201f1f'
  surface-container-high: '#2a2a2a'
  surface-container-highest: '#353534'
  on-surface: '#e5e2e1'
  on-surface-variant: '#c4c9ac'
  inverse-surface: '#e5e2e1'
  inverse-on-surface: '#313030'
  outline: '#8e9379'
  outline-variant: '#444933'
  surface-tint: '#abd600'
  primary: '#ffffff'
  on-primary: '#283500'
  primary-container: '#c3f400'
  on-primary-container: '#556d00'
  inverse-primary: '#506600'
  secondary: '#c8c6c5'
  on-secondary: '#303030'
  secondary-container: '#474746'
  on-secondary-container: '#b7b5b4'
  tertiary: '#ffffff'
  on-tertiary: '#2f3131'
  tertiary-container: '#e2e2e2'
  on-tertiary-container: '#636565'
  error: '#ffb4ab'
  on-error: '#690005'
  error-container: '#93000a'
  on-error-container: '#ffdad6'
  primary-fixed: '#c3f400'
  primary-fixed-dim: '#abd600'
  on-primary-fixed: '#161e00'
  on-primary-fixed-variant: '#3c4d00'
  secondary-fixed: '#e5e2e1'
  secondary-fixed-dim: '#c8c6c5'
  on-secondary-fixed: '#1b1b1c'
  on-secondary-fixed-variant: '#474746'
  tertiary-fixed: '#e2e2e2'
  tertiary-fixed-dim: '#c6c6c7'
  on-tertiary-fixed: '#1a1c1c'
  on-tertiary-fixed-variant: '#454747'
  background: '#131313'
  on-background: '#e5e2e1'
  surface-variant: '#353534'
typography:
  display-lg:
    fontFamily: Lexend
    fontSize: 64px
    fontWeight: '800'
    lineHeight: '1.1'
    letterSpacing: -0.04em
  headline-lg:
    fontFamily: Lexend
    fontSize: 32px
    fontWeight: '700'
    lineHeight: '1.2'
    letterSpacing: -0.02em
  headline-md:
    fontFamily: Lexend
    fontSize: 24px
    fontWeight: '600'
    lineHeight: '1.3'
  body-lg:
    fontFamily: Inter
    fontSize: 18px
    fontWeight: '400'
    lineHeight: '1.6'
  body-md:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: '1.5'
  label-bold:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '700'
    lineHeight: '1'
    letterSpacing: 0.05em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  unit: 8px
  container-max: 1440px
  gutter: 24px
  margin-mobile: 16px
  margin-desktop: 48px
---

## Brand & Style

This design system is engineered for a high-performance, premium fitness audience. It captures the raw energy of an elite training facility and translates it into a sophisticated digital experience. The brand personality is aggressive yet disciplined, using a "High-Performance Minimalism" approach.

The visual direction combines **Glassmorphism** with high-contrast functional elements. It leverages deep, immersive backgrounds to allow product photography and primary actions to "glow" with intensity. The emotional response is one of focus, luxury, and professional-grade capability.

## Colors

The palette is built on a foundation of "absolute focus." The primary color, **Electric Lime (#CCFF00)**, is used exclusively for momentum-shifting actions and critical performance data. It serves as a visual jolt against the dark environment.

- **Background:** Deep Charcoal (#121212) provides a void-like canvas that eliminates distractions.
- **Surface:** Slate Gray (#1E1E1E) is used for secondary containers and card backgrounds to create subtle structural depth.
- **Contrast:** Pure White (#FFFFFF) is reserved for high-readability typography, ensuring a 21:1 contrast ratio against the background for maximum legibility during intense activity.

## Typography

The typography strategy pairs **Lexend** for headlines and **Inter** for UI and body text. Lexend provides an athletic, wide-stanced geometry that evokes stability and speed. Inter is utilized for its systematic precision and unrivaled readability at smaller scales.

Headlines should be set with tight letter spacing to appear "locked in." Labels and small UI elements should utilize uppercase styling with increased letter spacing to maintain a technical, professional aesthetic.

## Layout & Spacing

This design system utilizes a **Fixed Grid** model for desktop to maintain a curated, editorial feel, transitioning to a fluid layout for mobile devices. The spacing rhythm is strictly based on an 8px base unit (0.5rem).

A 12-column grid is used for the e-commerce catalog, with generous 24px gutters to allow high-quality product imagery "room to breathe." Vertical rhythm is aggressive, using larger gaps (64px+) between sections to signify distinct phases of the user journey, mirroring the intervals of a high-intensity workout.

## Elevation & Depth

Hierarchy is established through **Glassmorphism** and tonal layering rather than traditional heavy shadows.

1.  **Base (Level 0):** Deep Charcoal (#121212) background.
2.  **Surface (Level 1):** Slate Gray (#1E1E1E) for static containers.
3.  **Glass (Level 2):** Semi-transparent layers (White at 5-10% opacity) with a 20px backdrop blur and a subtle 1px border (White at 15% opacity). This creates a "premium frosted" look that feels lightweight and high-tech.
4.  **Action (Level 3):** Elements that require immediate attention use the Electric Lime color, which naturally vibrates against the dark background, creating perceived elevation through color theory.

## Shapes

The shape language is "Calculated Softness." Elements utilize a **0.5rem (8px)** base radius. This provides a professional, modern feel that avoids the "toy-like" appearance of fully rounded pills while being more approachable than sharp, brutalist corners.

- **Standard Buttons & Inputs:** 8px radius.
- **Product Cards:** 16px (rounded-lg) to accommodate internal spacing and nested glass effects.
- **Feature Tags:** 4px (rounded-sm) to maintain a technical, tag-like appearance.

## Components

### Buttons
- **Primary:** Solid Electric Lime (#CCFF00) with Black text. No shadows. Subtle scale-down effect (98%) on click to simulate physical resistance.
- **Secondary:** Ghost style with a 1px Slate Gray border and white text.
- **Glass:** Semi-transparent background with backdrop blur for buttons sitting over imagery.

### Cards
Cards must utilize the glassmorphic style. They feature a 1px inner border (stroke) to catch light, simulating high-end gym equipment materials (carbon fiber, matte steel). No drop shadows are used; depth is achieved solely via backdrop-filter: blur(20px).

### Input Fields
Minimalist execution. Only a bottom border (2px) in Slate Gray that transitions to Electric Lime on focus. Label text should be small, uppercase, and high-tracking Lexend.

### Selection Controls
Checkboxes and radio buttons use the Electric Lime as the "active" fill. Checkmarks should be sharp and thin (1px stroke) to maintain the "professional-grade" aesthetic.

### Performance Sliders
For filtering by price or weight, use thick Slate Gray tracks with high-contrast Electric Lime handles. This tactile interaction should feel deliberate and heavy.