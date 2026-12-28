<?php

/** Words for the kinds of thing which share the list, view, merge and delete pages. */
function entityWords(string $type): array
{
	return [
		"album"  => ["type" => "album",  "plural" => "albums",  "Title" => "Album",  "Titles" => "Albums"],
		"artist" => ["type" => "artist", "plural" => "artists", "Title" => "Artist", "Titles" => "Artists"],
	][$type];
}
