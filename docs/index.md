---
name: Architecture

action:
  label: View on Packagist
  href: "{package.packagistUrl}"

views: components.packages

breadcrumbs:
  - label: Home
    href: route:home
  - label: Packages
    href: route:packages.index
  - label: "{technology.name} Packages"
    href: "url:/packages/{technology.slug}"
  - label: "{package.name}"

card:
  topic: architecture
  icon: grid
  tags: architecture actions tasks services dto data-transfer-object pipeline context generators clean-code ai-ready laravel-boost
  description: A lightweight application architecture for Laravel with Actions, Tasks, Services, typed Data objects and Contexts, plus their Artisan generators, built on the container and pipeline Laravel already ships.

seo:
  title: "{package.fullName} - Actions, Tasks, Services and DTOs"
  description: "{package.name} is a Laravel package for structuring applications with Actions, Tasks, Services, typed Data objects and Contexts, with Artisan generators. {package.downloadsShort}+ downloads, {package.license} licensed."
  keywords: laravel architecture, laravel actions, laravel tasks, laravel services, laravel dto, data transfer object, laravel pipeline, make:action, make:service, laravel boost, ai ready
  author: Pharaonic
  images:
    - "{package.cover}"
  openGraph:
    type: website
    siteName: Pharaonic
  twitter:
    card: summary_large_image

schema:
  "@type": SoftwareSourceCode
  name: "{package.name}"
  description: "{package.name} is a Laravel package for structuring applications with Actions, Tasks, Services, typed Data objects and Contexts."
  image: "{package.cover}"
  codeRepository: "{package.githubUrl}"
  programmingLanguage: PHP
  runtimePlatform: "{technology.name}"
  version: "{package.version}"
  datePublished: "{package.publishedAt}"
  dateModified: "{package.updatedAt}"
  license: "https://opensource.org/licenses/{package.license}"
  isAccessibleForFree: true
  sameAs:
    - "{package.githubUrl}"
    - "{package.packagistUrl}"
  author:
    "@id": url:/#organization
  publisher:
    "@id": url:/#organization
  interactionStatistic:
    "@type": InteractionCounter
    interactionType: https://schema.org/DownloadAction
    userInteractionCount: "{package.downloads}"
---
