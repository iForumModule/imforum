<ul class="imforum-block">
	<{foreach from=$block.posts item=post}>
	<li>
		<a href="<{$post.url}>"><{$post.subject}></a>
		<span class="imforum-meta"><{$post.topic}> &middot; <{$post.forum}> &middot; <{$post.poster}> &middot; <{$post.time}></span>
	</li>
	<{/foreach}>
</ul>
