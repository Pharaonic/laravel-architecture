---
view: components.packages.package-hero
badges:
  - label: Laravel Package
    color: blue
  - label: "{package.latestVersionLabel}"
    color: green
  - label: "{package.license} License"
    color: purple
  - label: "{package.downloadsShort}+ downloads"
    color: blue
  - label: AI Ready · Laravel Boost
    color: violet
eyebrow: "{package.name}"
title: Structure your use cases
highlight: without a framework on top
buttons:
  - label: View Full Documentation
    href: "{card.docsUrl}"
    style: primary
    icon: arrow-right
  - label: View on GitHub
    href: "{package.githubUrl}"
    style: ghost
    external: true
install: "{card.install}"
labels:
  copy: Copy
  copied: Copied!
---

Architecture gives your Laravel application Actions for use cases, Tasks for reusable steps, Services for business and integration code, typed Data objects and Contexts. Each one is a small abstract class built on Laravel's container and pipeline, so your code stays plain Laravel and you adopt only the pieces you need. It is AI ready: `php artisan boost:install` teaches your coding agent the whole package through Laravel Boost.
