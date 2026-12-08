---
title: Add a block type
weight: 20
description: Register a block type with its own editor form, so editors can place it on pages and its media is tracked.
doc_type: how-to
---

You end up with a new block type that editors can add to a page, with a real form instead of a JSON box, and that your site draws.

## Before you start

- `filagora/filagora-cms` installed.
- A package or application with a service provider.

## Steps

1. Register the type in your service provider's `boot` method. The fields describe the form, and one definition also cleans what is saved:

   ```php
   use Filagora\Cms\BlockTypes\BlockType;
   use Filagora\Cms\BlockTypes\BlockTypeRegistry;
   use Filagora\Cms\BlockTypes\Fields\Field;

   $this->app->make(BlockTypeRegistry::class)->register(
       new BlockType('testimonial', 'Testimonial', description: 'A quote with its source.', fields: [
           Field::markdown('quote', 'Quote'),
           Field::text('author', 'Author'),
           Field::media('Photo', 'photo_asset_id', 'photo_url'),
       ]),
   );
   ```

   The arguments are the key, the label shown to editors, and then named options: `description`, `fields` and `mediaPaths`. Without fields, the editor falls back to a JSON box.

2. Choose the fields from the ones available:

   | Field | For |
   | --- | --- |
   | `Field::text()`, `url()` | A single line, or a URL |
   | `Field::textarea()`, `markdown()` | Longer text, plain or Markdown |
   | `Field::select()` | One of a list: key, label, options as `value => label`, default |
   | `Field::toggle()`, `number()` | A switch, or a number |
   | `Field::strings()` | A list of lines |
   | `Field::items()` | A repeating group of other fields, with an optional `max` |
   | `Field::media()` | A picked media asset, with a URL fallback |

3. Draw the type on your site, as in [Show pages and menus](/docs/packages/cms/show-pages-and-menus-on-your-site/): a view for `cms.blocks.testimonial` that reads the block's `data`.

4. Keep an old key working, if you rename a type, by pointing it at the new one:

   ```php
   $this->app->make(BlockTypeRegistry::class)->alias('quote', 'testimonial');
   ```

## Change every type's form

To give all block types the same fields, extend the registry. The function receives each type that has a form, whether it was registered before or after, and returns the type to use:

```php
$this->app->make(BlockTypeRegistry::class)->extend(
    fn (BlockType $type): BlockType => $type->withFields([
        Field::text('heading', 'Heading'),
        ...array_map(
            fn (Field $field): Field => $field->key === 'title' ? $field->relabel('Sub-heading') : $field,
            $type->fields,
        ),
    ]),
);
```

The added values are saved in the block's `data` with the type's own, and your block views draw them. Blocks saved earlier do not have the new keys until they are saved again.

## Check it worked

Open a page in the dashboard and add a block. **Testimonial** is in the list with its form. Save, publish, and the block's `data` holds the fields you defined. The media library's usage count for the photo goes up, because the field tells the package where the asset id sits.

## Related

- [Show pages and menus on your site](/docs/packages/cms/show-pages-and-menus-on-your-site/)
- [CMS package reference](/docs/packages/cms/)
