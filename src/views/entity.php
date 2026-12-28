<?php
/**
 * @var array       $words        From entityWords()
 * @var array       $entity       The album or artist from the API: {id, name, uri, personUri?, image?}
 * @var string|null $imagePath    Path on this system to the image, if there's one to show
 * @var array       $tracks       Summarised tracks tagged with it (may be empty)
 * @var int         $currentPage  Current page number for the track list
 * @var int         $totalPages   Total pages for the track list
 * @var string|null $tracksError  Set if the track fetch failed
 */
$basePath = "/{$words['plural']}/" . urlencode((string)$entity["id"]);
$canWrite = hasScope("media-metadata:write");
$personUri = $entity["personUri"] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<title>Lucos Media Metadata Manager - <?=htmlspecialchars($entity["name"])?></title>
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
		<lucos-navbar bg-colour="#000020" aithne-origin="<?=htmlspecialchars(getenv('AITHNE_ORIGIN'))?>">Metadata Manager - <?=htmlspecialchars($entity["name"])?></lucos-navbar>
		<a href="/<?=$words['plural']?>" class="mock-button nav-home">&larr; All <?=$words['Titles']?></a>
		<div id="content">
			<h1><?=htmlspecialchars($entity["name"])?></h1>

<?php if ($imagePath !== null): ?>
			<img src="<?=htmlspecialchars($imagePath)?>" alt="" class="entity-image">
<?php endif; ?>

<?php if ($canWrite): ?>
			<a href="/<?=$words['plural']?>/merge?<?=htmlspecialchars(http_build_query(["targetId" => $entity["id"]]))?>" class="mock-button">Merge <?=$words['plural']?> into this one</a>
<?php endif; ?>

			<h2>Metadata</h2>
<?php if ($canWrite): ?>
			<form method="post" id="entityform">
				<?=csrfTokenField()?>
				<div class="form-field">
					<?php
					$key = "name";
					$values = [["name" => $entity["name"]]];
					$field = ["type" => "text", "hint" => "Human-readable name for this {$words['type']}"];
					$disabled = false;
					include __DIR__ . '/field.php';
					?>
				</div>
<?php if ($words['type'] === "artist"): ?>
				<input type="hidden" name="originalPersonUri" value="<?=htmlspecialchars($personUri)?>">
				<div class="form-field">
					<?php
					$key = "person";
					$values = $personUri === "" ? [] : [["uri" => $personUri]];
					$field = [
						"type" => "search",
						"types" => "Person",
						"allowed_origins" => "https://eolas.l42.eu",
						"max_items" => 1,
						"hint" => "The person this artist is",
					];
					include __DIR__ . '/field.php';
					?>
				</div>
<?php endif; ?>
				<input type="submit" value="Save" class="primary-submit" />
			</form>
<?php elseif ($personUri !== ""): ?>
			<p><a href="<?=htmlspecialchars($personUri)?>">The person this artist is</a></p>
<?php endif; ?>

			<h2>Tracks</h2>
<?php if (!empty($tracksError)): ?>
			<p>Couldn't load tracks for this <?=$words['type']?>: <?=htmlspecialchars($tracksError)?></p>
<?php elseif (empty($tracks)): ?>
			<p>No tracks for this <?=$words['type']?> yet.</p>
<?php else: ?>
			<ul id="results">
<?php foreach ($tracks as $track): ?>
				<li>
					<h3><a href="/tracks/<?=$track["id"]?>"><?=htmlspecialchars($track["title"])?></a></h3>
					<queue-controls data-trackurl="<?=htmlspecialchars($track["url"])?>" data-trackid="<?=$track["id"]?>"></queue-controls>
				</li>
<?php endforeach; ?>
			</ul>
			<div class="pagination">
<?php if ($currentPage > 1): ?>
				<a href="<?=$basePath?>?page=<?=$currentPage - 1?>">&larr; Prev</a> |
<?php endif; ?>
				Page <?=$currentPage?> out of <?=$totalPages?>
<?php if ($currentPage < $totalPages): ?>
				| <a href="<?=$basePath?>?page=<?=$currentPage + 1?>">Next &rarr;</a>
<?php endif; ?>
			</div>
<?php endif; ?>

<?php if (empty($tracks) && empty($tracksError) && $canWrite): ?>
			<form method="post" action="<?=$basePath?>/delete" data-confirm="Are you sure you want to delete <?=$words['type']?> <?=htmlspecialchars($entity["name"])?>?">
				<?=csrfTokenField()?>
				<input type="submit" value="Delete <?=$words['Title']?>" class="standalone danger" />
			</form>
<?php endif; ?>
		</div>
		<script src="/script.js" type="text/javascript"></script>
	</body>
</html>
