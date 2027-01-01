<?php
/**
 * imforum module definition
 *
 * imforum is the IPF-based successor of iForum. As soon as `object_items` is an
 * array, the core flags the module as IPF (ipf = 1), registers class/ under the
 * namespace mod_imforum and builds the tables from the object definitions.
 *
 * @copyright	The iForum project
 * @license		GNU GPL v2, see LICENSE
 * @package		imforum
 * @since		1.0
 */

defined('ICMS_ROOT_PATH') || die('ImpressCMS root path not defined');

include_once __DIR__ . '/include/common.php';

$modversion = [
	'name' => _MI_IMFORUM_NAME,
	'version' => '1.0.0',
	'status' => 'Beta 2',
	'status_version' => '1.0.0 Beta 2',
	'date' => '1 January 2027',
	'description' => _MI_IMFORUM_DESC,
	'author' => 'fiammybe',
	'author_realname' => 'David Janssens',
	'credits' => 'Based on the ideas of iForum, CBB and newbb',
	'license' => 'GNU GPL v2, see LICENSE',
	'official' => false,
	'dirname' => basename(__DIR__),
	'modname' => IMFORUM_DIRNAME,

	'iconsmall' => 'images/imforum_iconsmall.png',
	'iconbig' => 'images/imforum_iconbig.png',
	'image' => 'images/imforum_icon.png',

	'support_site_url' => 'https://github.com/iForumModule/imforum',
	'support_site_name' => 'imforum on GitHub',
	'submit_bug' => 'https://github.com/iForumModule/imforum/issues',
	'submit_feature' => 'https://github.com/iForumModule/imforum/issues',

	// IPF objects: one table <prefix>_imforum_<item> each, classes in class/.
	// Never remove or rename an item without a migration; the core would leave
	// the old table behind and create an empty new one.
	'object_items' => [
		'category', 'forum', 'moderator', 'topic', 'post', 'attachment', 'report',
		'suspension', 'readmark', 'online', 'digest', 'archive', 'permtemplate',
	],

	'onInstall' => 'include/onupdate.php',
	'onUpdate' => 'include/onupdate.php',

	'hasAdmin' => 1,
	'adminindex' => 'admin/index.php',
	'adminmenu' => 'admin/menu.php',

	'hasMain' => 1,
	'hasSearch' => 1,
	'search' => ['file' => 'include/search.inc.php', 'func' => 'imforum_search'],
	'hasComments' => 0,
	'hasNotification' => 1,
	// The core adds these to Systeem -> Autotasks when the module is installed or
	// updated; the interval is in minutes and can be changed there.
	'autotasks' => [
		['enabled' => true, 'name' => _MI_IMFORUM_TASK_DIGEST, 'code' => 'include/autotask_digest.php', 'interval' => 1440],
		['enabled' => true, 'name' => _MI_IMFORUM_TASK_CLEANUP, 'code' => 'include/autotask_cleanup.php', 'interval' => 1440],
	],

	'notification' => [
		'lookup_file' => 'include/notification.inc.php',
		'lookup_func' => 'imforum_notify_iteminfo',
		'category' => [
			[
				'name' => 'global',
				'title' => _MI_IMFORUM_NOTIFY_GLOBAL,
				'description' => _MI_IMFORUM_NOTIFY_GLOBAL_DSC,
				'subscribe_from' => ['index.php', 'viewall.php'],
			],
			[
				'name' => 'forum',
				'title' => _MI_IMFORUM_NOTIFY_FORUM,
				'description' => _MI_IMFORUM_NOTIFY_FORUM_DSC,
				'subscribe_from' => ['forum.php'],
				'item_name' => 'forum',
				'allow_bookmark' => 1,
			],
			[
				'name' => 'thread',
				'title' => _MI_IMFORUM_NOTIFY_THREAD,
				'description' => _MI_IMFORUM_NOTIFY_THREAD_DSC,
				'subscribe_from' => ['topic.php'],
				'item_name' => 'topic',
				'allow_bookmark' => 1,
			],
		],
		'event' => [
			[
				'name' => 'new_post', 'category' => 'thread',
				'title' => _MI_IMFORUM_NOTIFY_THREAD_NEWPOST, 'caption' => _MI_IMFORUM_NOTIFY_THREAD_NEWPOST_CAP,
				'description' => _MI_IMFORUM_NOTIFY_THREAD_NEWPOST_DSC, 'mail_template' => 'thread_newpost', 'mail_subject' => _MI_IMFORUM_NOTIFY_THREAD_NEWPOST_SBJ,
			],
			[
				'name' => 'new_thread', 'category' => 'forum',
				'title' => _MI_IMFORUM_NOTIFY_FORUM_NEWTHREAD, 'caption' => _MI_IMFORUM_NOTIFY_FORUM_NEWTHREAD_CAP,
				'description' => _MI_IMFORUM_NOTIFY_FORUM_NEWTHREAD_DSC, 'mail_template' => 'forum_newthread', 'mail_subject' => _MI_IMFORUM_NOTIFY_FORUM_NEWTHREAD_SBJ,
			],
			[
				'name' => 'new_post', 'category' => 'forum',
				'title' => _MI_IMFORUM_NOTIFY_FORUM_NEWPOST, 'caption' => _MI_IMFORUM_NOTIFY_FORUM_NEWPOST_CAP,
				'description' => _MI_IMFORUM_NOTIFY_FORUM_NEWPOST_DSC, 'mail_template' => 'forum_newpost', 'mail_subject' => _MI_IMFORUM_NOTIFY_FORUM_NEWPOST_SBJ,
			],
			[
				'name' => 'new_thread', 'category' => 'global',
				'title' => _MI_IMFORUM_NOTIFY_GLOBAL_NEWTHREAD, 'caption' => _MI_IMFORUM_NOTIFY_GLOBAL_NEWTHREAD_CAP,
				'description' => _MI_IMFORUM_NOTIFY_GLOBAL_NEWTHREAD_DSC, 'mail_template' => 'global_newthread', 'mail_subject' => _MI_IMFORUM_NOTIFY_GLOBAL_NEWTHREAD_SBJ,
			],
			[
				'name' => 'digest', 'category' => 'global',
				'title' => _MI_IMFORUM_NOTIFY_GLOBAL_DIGEST, 'caption' => _MI_IMFORUM_NOTIFY_GLOBAL_DIGEST_CAP,
				'description' => _MI_IMFORUM_NOTIFY_GLOBAL_DIGEST_DSC, 'mail_template' => 'global_digest', 'mail_subject' => _MI_IMFORUM_NOTIFY_GLOBAL_DIGEST_SBJ,
			],
			[
				'name' => 'new_post', 'category' => 'global',
				'title' => _MI_IMFORUM_NOTIFY_GLOBAL_NEWPOST, 'caption' => _MI_IMFORUM_NOTIFY_GLOBAL_NEWPOST_CAP,
				'description' => _MI_IMFORUM_NOTIFY_GLOBAL_NEWPOST_DSC, 'mail_template' => 'global_newpost', 'mail_subject' => _MI_IMFORUM_NOTIFY_GLOBAL_NEWPOST_SBJ,
			],
		],
	],

	'templates' => [
		['file' => 'imforum_index.html.tpl', 'description' => 'Forum index'],
		['file' => 'imforum_admin_index.html.tpl', 'description' => 'Administration index'],
		['file' => 'imforum_admin.html.tpl', 'description' => 'Administration page'],
		['file' => 'imforum_forum.html.tpl', 'description' => 'Forum with its topics'],
		['file' => 'imforum_topic.html.tpl', 'description' => 'Topic with its posts'],
		['file' => 'imforum_post.html.tpl', 'description' => 'Form to write, edit or delete a post'],
		['file' => 'imforum_moderate.html.tpl', 'description' => 'Moderation forms, the queue of waiting posts and the reports'],
		['file' => 'imforum_viewall.html.tpl', 'description' => 'Topics of all forums'],
		['file' => 'imforum_archive.html.tpl', 'description' => 'Archived topics'],
		['file' => 'imforum_breadcrumb.html.tpl', 'description' => 'Path above a page'],
		['file' => 'imforum_topiclist.html.tpl', 'description' => 'List of topics'],
		['file' => 'imforum_online.html.tpl', 'description' => 'Who is online'],
	],

	'blocks' => [
		[
			'file' => 'imforum_blocks.php',
			'name' => _MI_IMFORUM_BLOCK_RECENT,
			'description' => _MI_IMFORUM_BLOCK_RECENT_DSC,
			'show_func' => 'imforum_block_recent',
			'edit_func' => 'imforum_block_edit_recent',
			'options' => '10',
			'template' => 'imforum_block_topics.html.tpl',
		],
		[
			'file' => 'imforum_blocks.php',
			'name' => _MI_IMFORUM_BLOCK_POSTS,
			'description' => _MI_IMFORUM_BLOCK_POSTS_DSC,
			'show_func' => 'imforum_block_posts',
			'edit_func' => 'imforum_block_edit_recent',
			'options' => '10',
			'template' => 'imforum_block_posts.html.tpl',
		],
		[
			'file' => 'imforum_blocks.php',
			'name' => _MI_IMFORUM_BLOCK_HOT,
			'description' => _MI_IMFORUM_BLOCK_HOT_DSC,
			'show_func' => 'imforum_block_hot',
			'edit_func' => 'imforum_block_edit_hot',
			'options' => '10|30',
			'template' => 'imforum_block_topics.html.tpl',
		],
		[
			'file' => 'imforum_blocks.php',
			'name' => _MI_IMFORUM_BLOCK_TOPPOSTERS,
			'description' => _MI_IMFORUM_BLOCK_TOPPOSTERS_DSC,
			'show_func' => 'imforum_block_topposters',
			'edit_func' => 'imforum_block_edit_recent',
			'options' => '10',
			'template' => 'imforum_block_topposters.html.tpl',
		],
	],

	// Preferences. The first one creates the config array, which is what turns
	// on the Preferences link of the module: do not declare an empty 'config'.
	'config' => [
		[
			'name' => 'topics_per_page',
			'title' => '_MI_IMFORUM_CFG_TOPICS_PER_PAGE',
			'description' => '_MI_IMFORUM_CFG_TOPICS_PER_PAGE_DSC',
			'formtype' => 'textbox',
			'valuetype' => 'int',
			'default' => 20,
		],
		[
			'name' => 'posts_per_page',
			'title' => '_MI_IMFORUM_CFG_POSTS_PER_PAGE',
			'description' => '_MI_IMFORUM_CFG_POSTS_PER_PAGE_DSC',
			'formtype' => 'textbox',
			'valuetype' => 'int',
			'default' => 10,
		],
		[
			'name' => 'default_view',
			'title' => '_MI_IMFORUM_CFG_DEFAULT_VIEW',
			'description' => '_MI_IMFORUM_CFG_DEFAULT_VIEW_DSC',
			'formtype' => 'select',
			'valuetype' => 'text',
			'default' => 'flat',
			'options' => ['_MI_IMFORUM_VIEW_FLAT' => 'flat', '_MI_IMFORUM_VIEW_TREE' => 'tree'],
		],
		[
			'name' => 'show_online',
			'title' => '_MI_IMFORUM_CFG_SHOW_ONLINE',
			'description' => '_MI_IMFORUM_CFG_SHOW_ONLINE_DSC',
			'formtype' => 'yesno',
			'valuetype' => 'int',
			'default' => 1,
		],
		[
			'name' => 'online_minutes',
			'title' => '_MI_IMFORUM_CFG_ONLINE_MINUTES',
			'description' => '_MI_IMFORUM_CFG_ONLINE_MINUTES_DSC',
			'formtype' => 'textbox',
			'valuetype' => 'int',
			'default' => 15,
		],
		[
			'name' => 'rss_items',
			'title' => '_MI_IMFORUM_CFG_RSS_ITEMS',
			'description' => '_MI_IMFORUM_CFG_RSS_ITEMS_DSC',
			'formtype' => 'textbox',
			'valuetype' => 'int',
			'default' => 20,
		],
		[
			'name' => 'edit_timelimit',
			'title' => '_MI_IMFORUM_CFG_EDIT_TIMELIMIT',
			'description' => '_MI_IMFORUM_CFG_EDIT_TIMELIMIT_DSC',
			'formtype' => 'textbox',
			'valuetype' => 'int',
			'default' => 30,
		],
		[
			'name' => 'flood_seconds',
			'title' => '_MI_IMFORUM_CFG_FLOOD_SECONDS',
			'description' => '_MI_IMFORUM_CFG_FLOOD_SECONDS_DSC',
			'formtype' => 'textbox',
			'valuetype' => 'int',
			'default' => 30,
		],
		[
			'name' => 'quickreply_enabled',
			'title' => '_MI_IMFORUM_CFG_QUICKREPLY',
			'description' => '_MI_IMFORUM_CFG_QUICKREPLY_DSC',
			'formtype' => 'yesno',
			'valuetype' => 'int',
			'default' => 1,
		],
		[
			'name' => 'captcha_guests',
			'title' => '_MI_IMFORUM_CFG_CAPTCHA_GUESTS',
			'description' => '_MI_IMFORUM_CFG_CAPTCHA_GUESTS_DSC',
			'formtype' => 'yesno',
			'valuetype' => 'int',
			'default' => 1,
		],
		[
			'name' => 'attach_max_files',
			'title' => '_MI_IMFORUM_CFG_ATTACH_MAX_FILES',
			'description' => '_MI_IMFORUM_CFG_ATTACH_MAX_FILES_DSC',
			'formtype' => 'textbox',
			'valuetype' => 'int',
			'default' => 3,
		],
		[
			'name' => 'subject_prefix',
			'title' => '_MI_IMFORUM_CFG_SUBJECT_PREFIX',
			'description' => '_MI_IMFORUM_CFG_SUBJECT_PREFIX_DSC',
			'formtype' => 'textbox',
			'valuetype' => 'text',
			'default' => '',
		],
		[
			'name' => 'disclaimer_show',
			'title' => '_MI_IMFORUM_CFG_DISCLAIMER_SHOW',
			'description' => '_MI_IMFORUM_CFG_DISCLAIMER_SHOW_DSC',
			'formtype' => 'yesno',
			'valuetype' => 'int',
			'default' => 0,
		],
		[
			'name' => 'disclaimer',
			'title' => '_MI_IMFORUM_CFG_DISCLAIMER',
			'description' => '_MI_IMFORUM_CFG_DISCLAIMER_DSC',
			'formtype' => 'textarea',
			'valuetype' => 'text',
			'default' => '',
		],
		[
			'name' => 'read_expire_days',
			'title' => '_MI_IMFORUM_CFG_READ_EXPIRE',
			'description' => '_MI_IMFORUM_CFG_READ_EXPIRE_DSC',
			'formtype' => 'textbox',
			'valuetype' => 'int',
			'default' => 90,
		],
	],
];
