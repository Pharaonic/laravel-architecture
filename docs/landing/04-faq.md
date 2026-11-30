---
view: components.home.faq
badge: FAQ
title: "{package.name}"
highlight: Questions
subtitle: "Quick answers about installing and using {package.name}."
---

## What is {package.name}?

{card.description} It's a free, open-source {technology.name} package by Pharaonic.

## How do I install {package.name}?

Run `composer require {package.composer}` in your project's root directory.

## What does {package.name} require?

The latest release requires {package.requiresText}.

## Does it enforce the architecture?

No. The dependency rules are recommendations in the documentation. Nothing validates, intercepts or wraps your calls at runtime, and you can adopt one class without the others.

## Do I have to use modules?

No. The generators write to `app/` by default and accept a `--path` for any folder your `composer.json` maps with PSR-4, with or without a modules package.

## Does it handle database transactions?

No, on purpose. Wrap the writes that belong together in `DB::transaction()` inside your Action, as you would anywhere else in Laravel.

## How do I test code that uses Actions and Services?

`make()` resolves through the container, so Laravel's `$this->mock()`, bindings and fakes work as usual.

## Is {package.name} free to use?

Yes. {package.name} is open source under the {package.license} license, so you can use it in personal and commercial projects.

## Where can I find the {package.name} documentation?

Read the [{package.name} documentation]({package.docsUrl}) for setup, configuration, and usage examples.

## How do I report a bug or contribute to {package.name}?

Open an issue or a pull request on [GitHub]({package.githubUrl}), ask in [GitHub Discussions](https://github.com/orgs/Pharaonic/discussions), or chat with us on [Discord](https://discord.gg/XQG9RhvEvf).
