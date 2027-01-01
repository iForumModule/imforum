<div class="imforum">
	<{include file="db:imforum_breadcrumb.html.tpl"}>
	<h1><{if $imforum_topic.prefix}>[<{$imforum_topic.prefix}>] <{/if}><{$imforum_topic.title}><{if $imforum_topic.locked}> <span class="imforum-badge"><{$smarty.const._MD_IMFORUM_LOCKED}></span><{/if}></h1>
	<p class="imforum-tools">
		<{$imforum_topic.replies}> <{$smarty.const._MD_IMFORUM_REPLIES}>, <{$imforum_topic.views}> <{$smarty.const._MD_IMFORUM_VIEWS}>
		&middot;
		<{if $imforum_mode == 'tree'}><a href="<{$imforum_flat_url}>"><{$smarty.const._MD_IMFORUM_VIEW_FLAT}></a> | <strong><{$smarty.const._MD_IMFORUM_VIEW_TREE}></strong>
		<{else}><strong><{$smarty.const._MD_IMFORUM_VIEW_FLAT}></strong> | <a href="<{$imforum_tree_url}>"><{$smarty.const._MD_IMFORUM_VIEW_TREE}></a><{/if}>
	</p>

	<{if $imforum_mod_tools}>
	<p class="imforum-modtools"><strong><{$smarty.const._MD_IMFORUM_MODERATION}>:</strong>
		<{foreach from=$imforum_mod_tools item=tool}><a href="<{$tool.url}>"><{$tool.label}></a> <{/foreach}>
	</p>
	<{/if}>
	<{if $imforum_reply_url}><p class="imforum-actions"><a class="imforum-button" href="<{$imforum_reply_url}>"><{$smarty.const._MD_IMFORUM_REPLY}></a></p><{/if}>
	<{$imforum_pager}>
	<{foreach from=$imforum_posts item=post}>
	<article class="imforum-post imforum-depth-<{$post.depth}>" id="post-<{$post.post_id}>">
		<aside class="imforum-poster">
			<{if $post.poster}>
				<{if $post.poster.avatar}><img class="imforum-avatar" src="<{$post.poster.avatar}>" alt="" /><{/if}>
				<strong><a href="<{$post.poster.url}>"><{$post.poster.name}></a></strong>
				<{if $post.poster.online}><span class="imforum-badge imforum-new" title="<{$smarty.const._MD_IMFORUM_ONLINE_NOW}>">&#9679;</span><{/if}>
				<{if $post.poster.rank_title}><div class="imforum-meta"><{if $post.poster.rank_image}><img src="<{$post.poster.rank_image}>" alt="" /><{/if}> <{$post.poster.rank_title}></div><{/if}>
				<{if $post.poster.groups}><div class="imforum-meta"><{foreach from=$post.poster.groups item=group name=groups}><{$group}><{if !$smarty.foreach.groups.last}>, <{/if}><{/foreach}></div><{/if}>
				<div class="imforum-meta"><{$smarty.const._MD_IMFORUM_POSTS}>: <{$post.poster.posts}></div>
				<div class="imforum-meta"><{$smarty.const._MD_IMFORUM_JOINED}>: <{$post.poster.regdate}></div>
			<{else}>
				<strong><{$post.author}></strong>
			<{/if}>
		</aside>
		<div class="imforum-post-body">
			<div class="imforum-post-head">
				<a href="<{$post.url}>" class="imforum-permalink">#<{$post.post_id}></a>
				<strong><{$post.subject}></strong>
				<span class="imforum-meta"><{$post.time}></span>
			</div>
			<div class="imforum-post-text">
				<{if $post.locked}>
					<p class="imforum-notice"><{if $post.lock == 'karma'}><{$smarty.const._MD_IMFORUM_LOCK_KARMA}><{else}><{$smarty.const._MD_IMFORUM_LOCK_REPLY}><{/if}></p>
				<{else}>
					<{$post.text}>
				<{/if}>
			</div>
			<{if $post.attachments}>
				<div class="imforum-attachments"><strong><{$smarty.const._MD_IMFORUM_ATTACHMENTS}>:</strong>
					<ul>
					<{foreach from=$post.attachments item=attachment}>
						<li><a href="<{$attachment.url}>"><{$attachment.name}></a> <span class="imforum-meta">(<{$attachment.size}>, <{$attachment.downloads}> <{$smarty.const._MD_IMFORUM_DOWNLOADS}>)</span></li>
					<{/foreach}>
					</ul>
				</div>
			<{/if}>
			<{if $post.signature}><div class="imforum-signature"><{$post.signature}></div><{/if}>
			<{if $post.edits}>
				<div class="imforum-meta"><{$smarty.const._MD_IMFORUM_EDITED_BY}>
					<{foreach from=$post.edits item=edit name=edits}><{$edit.name}> (<{$edit.time}>)<{if !$smarty.foreach.edits.last}>, <{/if}><{/foreach}>
				</div>
			<{/if}>
			<{if $post.reply_url || $post.edit_url || $post.delete_url || $post.report_url || $post.split_url || $post.suspend_url}>
				<div class="imforum-post-actions">
					<{if $post.reply_url}><a href="<{$post.reply_url}>"><{$smarty.const._MD_IMFORUM_REPLY}></a><{/if}>
					<{if $post.quote_url}><a href="<{$post.quote_url}>"><{$smarty.const._MD_IMFORUM_QUOTE}></a><{/if}>
					<{if $post.edit_url}><a href="<{$post.edit_url}>"><{$smarty.const._MD_IMFORUM_EDIT}></a><{/if}>
					<{if $post.delete_url}><a href="<{$post.delete_url}>"><{$smarty.const._MD_IMFORUM_DELETE}></a><{/if}>
					<{if $post.report_url}><a href="<{$post.report_url}>"><{$smarty.const._MD_IMFORUM_REPORT}></a><{/if}>
					<{if $post.split_url}><a href="<{$post.split_url}>"><{$smarty.const._MD_IMFORUM_MOD_SPLIT}></a><{/if}>
					<{if $post.suspend_url}><a href="<{$post.suspend_url}>"><{$smarty.const._MD_IMFORUM_MOD_SUSPEND}></a><{/if}>
				</div>
			<{/if}>
		</div>
	</article>
	<{/foreach}>
	<{$imforum_pager}>

	<{if $imforum_quickreply}>
	<form method="post" action="<{$imforum_quickreply.action}>" class="imforum-quickreply">
		<h2><{$smarty.const._MD_IMFORUM_QUICKREPLY}></h2>
		<{$imforum_quickreply.token}>
		<input type="hidden" name="do" value="reply" />
		<input type="hidden" name="forum" value="<{$imforum_quickreply.forum}>" />
		<input type="hidden" name="topic" value="<{$imforum_quickreply.topic}>" />
		<input type="hidden" name="subject" value="<{$imforum_quickreply.subject}>" />
		<input type="hidden" name="dosmiley" value="1" /><input type="hidden" name="doxcode" value="1" /><input type="hidden" name="doimage" value="1" /><input type="hidden" name="dobr" value="1" />
		<{if $imforum_quickreply.signature}><input type="hidden" name="attachsig" value="1" /><{/if}>
		<{if $imforum_quickreply.guest}><p><label><{$smarty.const._MD_IMFORUM_YOUR_NAME}> <input type="text" name="poster_name" maxlength="25" /></label></p><{/if}>
		<p><textarea name="post_text" rows="6" cols="60" required="required"></textarea></p>
		<p><button type="submit"><{$smarty.const._MD_IMFORUM_POST}></button></p>
	</form>
	<{/if}>

	<p><a href="<{$imforum_topic.forum_url}>">&laquo; <{$imforum_topic.forum_name}></a></p>
	<{include file="db:system_notification_select.html"}>
	<{include file="db:imforum_online.html.tpl"}>
</div>
