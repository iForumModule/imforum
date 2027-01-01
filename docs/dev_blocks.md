# Blocks in imforum

How a block works in this module, with examples from the code. After reading this you can add a new block yourself; the "latest posts" block at the bottom is the reference implementation.

## The four files of a block

Every block touches four places:

| File | What goes there |
| --- | --- |
| `src/icms_version.php` | Registration in `$modversion['blocks']` |
| `src/blocks/imforum_blocks.php` | The `show` and `edit` functions |
| `src/templates/blocks/<name>.html.tpl` | The Smarty template |
| `src/language/<locale>/modinfo.php` | Name and description (`_MI_IMFORUM_BLOCK_*`) |
| `src/language/<locale>/main.php` | Strings the template prints (`_MD_IMFORUM_*`) |

All blocks share one PHP file, `src/blocks/imforum_blocks.php`. A block is a pair of functions there plus its own template; there is no class per block.

## Registration in icms_version.php

```php
// src/icms_version.php
'blocks' => [
    [
        'file'        => 'imforum_blocks.php',
        'name'        => _MI_IMFORUM_BLOCK_RECENT,
        'description' => _MI_IMFORUM_BLOCK_RECENT_DSC,
        'show_func'   => 'imforum_block_recent',
        'edit_func'   => 'imforum_block_edit_recent',
        'options'     => '10',
        'template'    => 'imforum_block_topics.html.tpl',
    ],
    // ...
],
```

- **`file`** — always `imforum_blocks.php`; the core includes it once and calls the functions by name.
- **`name` / `description`** — translation constants from `modinfo.php`, loaded by `include/common.php` so they are defined when the core reads this file.
- **`show_func`** — builds the data for the template.
- **`edit_func`** — prints the options form in the block administration. Optional; without it the block has no configurable options.
- **`options`** — default option values, separated by `|`. The core splits this string and passes the parts to the functions as `$options`. `'10|30'` becomes `[0 => '10', 1 => '30']`.
- **`template`** — file under `templates/blocks/`. The core does not register block templates in `$modversion['templates']`; listing them there too would show them as page templates.

Installing or updating the module reads this array and creates the block entries in the database. After changing a block definition, run the module update in System > Modules.

## The show function

```php
// src/blocks/imforum_blocks.php
/**
 * @param array<int, string|int> $options 0: number of topics
 * @return array<string, mixed>|false
 */
function imforum_block_recent($options) {
    $permissions = mod_imforum_PermissionService::forCurrentUser();
    $found = icms_getModuleHandler('topic', IMFORUM_DIRNAME)->findRecent(
        $permissions->getReadableForumIds(), 0, max(1, (int) ($options[0] ?? 10))
    );
    $rows = imforum_block_topic_rows($found['ids'], $permissions);
    return $rows ? ['topics' => $rows, 'all_url' => mod_imforum_View::link('viewall')] : false;
}
```

The contract:

- **`$options`** arrives as an array of strings, in the order of the `options` string in `icms_version.php`. Cast and bound every value: `max(1, (int) ($options[0] ?? 10))`.
- **Return `false`** when there is nothing to show. The core then hides the block entirely, including its title.
- **Return an array** otherwise. Its keys become `$block.<key>` in the template: returning `['topics' => $rows]` makes `$block.topics` available.
- **Every string in the array must be ready to print.** Templates do not escape; they print values as they are (see the header of `src/class/View.php`). Use the helpers below.

### Rules every show function follows

1. **Show only what the visitor may read.** Start with `$permissions = mod_imforum_PermissionService::forCurrentUser();` and pass `$permissions->getReadableForumIds()` to every query. The block file states this in its header: "The blocks show only what the visitor may read."
2. **Only approved content.** The handler methods filter on `approved = 1`; a raw query must do the same.
3. **Escape through `mod_imforum_View`.** Links via `View::link()`, times via `View::time()`, poster names via `View::poster()`. These return escaped strings.

### Shared helpers in the block file

`imforum_block_topic_rows()` builds the rows for the two topic blocks, so they stay identical:

```php
function imforum_block_topic_rows(array $topicIds, mod_imforum_PermissionService $permissions): array {
    $topics = icms_getModuleHandler('topic', IMFORUM_DIRNAME)->getByIds($topicIds);
    $summaries = icms_getModuleHandler('post', IMFORUM_DIRNAME)->getSummaries(...);
    $rows = [];
    foreach ($topics as $topicId => $topic) {
        $forum = $permissions->getForum((int) $topic->getVar('forum_id', 'e'));
        $rows[] = [
            'url'     => mod_imforum_View::link('topic', ['topic' => $topicId, 'post' => $lastPostId]) . '#post-' . $lastPostId,
            'title'   => $topic->getVar('topic_title'),
            'forum'   => $forum === null ? '' : $forum->getVar('forum_name'),
            'replies' => (int) $topic->getVar('topic_replies', 'e'),
            'time'    => mod_imforum_View::time(...),
        ];
    }
    return $rows;
}
```

When a new block needs the same rows as an existing one, extract a shared function like this instead of copying the loop.

### Getting data

- **Through a handler**: `icms_getModuleHandler('post', IMFORUM_DIRNAME)` returns the IPF handler. Add a method to the handler when the query is reusable or complex, as `PostHandler::getTopPosters()` and `TopicHandler::findRecent()` do.
- **Raw SQL**: `mod_imforum_Db::rows($sql, $params)` with bound parameters. Use `mod_imforum_Db::table('post')` for table names and `mod_imforum_Db::marks($ids)` for `IN (...)` placeholders. Never glue values into the SQL.

## The edit function

```php
function imforum_block_edit_recent($options): string {
    return '<label>' . _MI_IMFORUM_BLOCK_OPT_COUNT
        . ' <input type="text" name="options[0]" value="' . (int) ($options[0] ?? 10) . '" size="3" /></label>';
}
```

- Returns HTML for the options form in the block administration.
- Input names are `options[0]`, `options[1]`, ... matching the indexes the show function reads.
- Labels come from `modinfo.php` (`_MI_IMFORUM_BLOCK_OPT_*`), because the administration runs in the admin language context.
- Cast the current value to `int` before printing it back.

One edit function can serve several blocks: `imforum_block_edit_recent` is reused by the topposter block, which has the same single "number of items" option.

## The template

```smarty
{* src/templates/blocks/imforum_block_topics.html.tpl *}
<ul class="imforum-block">
    <{foreach from=$block.topics item=topic}>
    <li>
        <a href="<{$topic.url}>"><{$topic.title}></a>
        <span class="imforum-meta"><{$topic.forum}> &middot; <{$topic.replies}> <{$smarty.const._MD_IMFORUM_REPLIES}> &middot; <{$topic.time}></span>
    </li>
    <{/foreach}>
</ul>
<p class="imforum-block-more"><a href="<{$block.all_url}>"><{$smarty.const._MD_IMFORUM_VIEWALL_LATEST}></a></p>
```

- The delimiters are `<{` and `}>` instead of `{` and `}`.
- `$block` is the array the show function returned.
- `{$smarty.const._MD_IMFORUM_...}` prints a language constant from `main.php`, which the block file loads with `icms_loadLanguageFile(IMFORUM_DIRNAME, 'main')`.
- Values are printed as they are; escaping happened in the show function.
- The wrapper class `imforum-block` and `imforum-meta` for the secondary line are the conventions the theme styles.

Two blocks can share one template (`imforum_block_topics.html.tpl` serves "latest" and "busiest") when they return the same array shape.

## Language constants

`modinfo.php` (admin and block lists):

```php
define('_MI_IMFORUM_BLOCK_RECENT', 'Latest topics');
define('_MI_IMFORUM_BLOCK_RECENT_DSC', 'The topics with the newest posts');
define('_MI_IMFORUM_BLOCK_OPT_COUNT', 'Number of items');
```

`main.php` (visitor-facing, used in templates):

```php
define('_MD_IMFORUM_REPLIES', 'Replies');
define('_MD_IMFORUM_VIEWALL_LATEST', 'Latest topics');
```

Both files exist in `language/english/` and `language/nederlands/` and must define exactly the same constants; `LanguageParityTest` fails the build when they drift apart. English is the source for Crowdin.

## Checklist for a new block

1. Add a query method to the handler in `src/class/<Item>Handler.php` (permissions filter, `approved = 1`, bound parameters).
2. Add the `show` function to `src/blocks/imforum_blocks.php`; return `false` when empty.
3. Add the `edit` function when the block has options; reuse an existing one when the options match.
4. Create `src/templates/blocks/<name>.html.tpl`.
5. Register the block in `$modversion['blocks']` in `src/icms_version.php`.
6. Add `_MI_IMFORUM_BLOCK_*` constants to both `modinfo.php` files and `_MD_IMFORUM_*` constants to both `main.php` files.
7. Run the unit tests: `vendor/bin/phpunit --testsuite unit` (or the configured test suite). `ModuleDefinitionTest` and `LanguageParityTest` guard the registration and the translations.

## Reference: the latest posts block

The "latest posts" block (`imforum_block_posts`) shows the newest posts across all forums the visitor may read, next to the existing "latest topics" block that shows topics. The difference: a topic block lists one row per topic (its last post), the posts block lists one row per post, so an active topic can appear several times.

- **Query**: `PostHandler::findRecentPosts()` selects approved posts in the readable forums, newest first, with the topic title joined in.
- **Show function**: `imforum_block_posts()` in `src/blocks/imforum_blocks.php`.
- **Template**: `src/templates/blocks/imforum_block_posts.html.tpl`, one row per post with subject, topic, forum, poster and time, linking to the post inside its topic.
- **Options**: number of posts (`options[0]`), edited by the shared `imforum_block_edit_recent()`.
