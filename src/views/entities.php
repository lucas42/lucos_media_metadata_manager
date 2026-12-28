<?php
/**
 * @var array $words        From entityWords()
 * @var array $entities     List of records from the API
 * @var int   $currentPage  Current page number (1-indexed)
 * @var int   $totalPages   Total number of pages available
 */
?>
<!DOCTYPE html>
<html>
	<head>
		<title>Lucos Media Metadata Manager - <?=$words['Titles']?></title>
		<link href="/style.css" rel="stylesheet">
		<link rel="icon" href="/icon" />
		<link rel="manifest" href="/manifest.json" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<meta name="mobile-web-app-capable" content="yes">
		<script type="text/javascript">
			const mediaManager = "<?=htmlspecialchars(getenv('MEDIA_MANAGER_URL'))?>";
			const mediaManager_apiKey = "<?= hasScope('media-manager:use') ? htmlspecialchars(getenv('KEY_LUCOS_MEDIA_MANAGER')) : '' ?>";
		</script>
	</head>
	<body>
		<lucos-navbar bg-colour="#000020" aithne-origin="<?=htmlspecialchars(getenv('AITHNE_ORIGIN'))?>">Metadata Manager - <?=$words['Titles']?></lucos-navbar>
		<a href="/" class="mock-button nav-home">&larr; Home </a>
		<div id="content">
			<h1><?=$words['Titles']?></h1>
			<a href="/<?=$words['plural']?>/merge" class="mock-button">Merge <?=$words['plural']?></a>
<?php if (empty($entities)) { ?>
			<p>No <?=$words['plural']?> yet.</p>
<?php } else { ?>
			<ul id="results">
<?php foreach ($entities as $entity) { ?>
				<li>
					<h3><a href="/<?=$words['plural']?>/<?=htmlspecialchars(urlencode((string)$entity["id"]))?>"><?=htmlspecialchars($entity["name"])?></a></h3>
				</li>
<?php } ?>
			</ul>
			<div class="pagination">
<?php
	$nextpage = $currentPage + 1;
	$prevpage = $currentPage - 1;
	if ($prevpage > 0) {
?>				<a href="/<?=$words['plural']?>?page=<?=$prevpage?>">&larr; Prev</a> |
<?php } ?>
				Page <?=$currentPage?> out of <?=$totalPages?>
<?php if ($currentPage < $totalPages) { ?>
				| <a href="/<?=$words['plural']?>?page=<?=$nextpage?>">Next &rarr;</a>
<?php } ?>
			</div>
<?php } ?>
		</div>
		<script src="/script.js" type="text/javascript"></script>
	</body>
</html>
