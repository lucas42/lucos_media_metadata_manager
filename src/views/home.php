<!DOCTYPE html>
<html>
	<head>
		<title>Lucos Media Metadata Manager</title>
		<link href="/style.css" rel="stylesheet">
		<link rel="icon" href="/icon" />
		<link rel="manifest" href="/manifest.json" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<meta name="mobile-web-app-capable" content="yes">
	</head>
	<body>
		<lucos-navbar bg-colour="#000020" aithne-origin="<?=htmlspecialchars(getenv('AITHNE_ORIGIN'))?>">Metadata Manager</lucos-navbar>
		<div id="content">
			<h2>Tracks</h2>
			<form method="get" action="/search/full">
				<div class="form-field">
					<label for="search-term" class="key-label">Search Term</label>
					<span class="form-input">
						<input type="text" name="q" id="search-term"/>
					</span>
					<input type="submit" value="Search" />
				</div>
			</form>
			<form method="get" action="/tracks">
				<div class="form-field">
					<label for="trackid" class="key-label">Track ID</label>
					<span class="form-input">
						<input type="text" name="trackid" id="trackid"/>
					</span>
					<input type="submit" value="View Track" />
				</div>
			</form>
			<form method="post" action="/tracks">
				<input type="hidden" name="random" value="true"/>
				<input type="submit" value="View Random Track" class="standalone" />
			</form>
			<a href="/search#advanced" class="standalone">Advanced Search / Bulk Edit</a>
			<h2>Collections</h2>
			<form method="get" action="/collections">
				<div class="form-field">
					<label for="slug" class="key-label">Slug</label>
					<span class="form-input">
						<input type="text" name="slug" id="slug"/>
					</span>
					<input type="submit" value="View Collection" />
				</div>
			</form>
			<form method="get" action="/collections">
				<input type="submit" value="List All Collections" class="standalone" />
			</form>
			<h2>Albums</h2>
			<form method="get" action="/albums">
				<div class="form-field">
					<label for="albumid" class="key-label">Album ID</label>
					<span class="form-input">
						<input type="text" name="albumid" id="albumid"/>
					</span>
					<input type="submit" value="View Album" />
				</div>
			</form>
			<form method="get" action="/albums">
				<input type="submit" value="List All Albums" class="standalone" />
			</form>
			<h2>Artists</h2>
			<form method="get" action="/artists">
				<div class="form-field">
					<label for="artistid" class="key-label">Artist ID</label>
					<span class="form-input">
						<input type="text" name="artistid" id="artistid"/>
					</span>
					<input type="submit" value="View Artist" />
				</div>
			</form>
			<form method="get" action="/artists">
				<input type="submit" value="List All Artists" class="standalone" />
			</form>
		</div>
		<script src="/script.js" type="text/javascript"></script>
	</body>
</html>