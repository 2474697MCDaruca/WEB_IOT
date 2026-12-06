<?php
$root=__DIR__.'/../assets/img';
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS)) as $file){
 if(!preg_match('/\.(png|jpe?g)$/i',$file->getFilename())||$file->getSize()<100000)continue;
 $source=$file->getPathname(); $info=getimagesize($source);
 if(!$info)continue;
 $im=$info[2]===IMAGETYPE_PNG?imagecreatefrompng($source):imagecreatefromjpeg($source);
 $max=str_contains($source,'mnb-resort-brand')?640:1280;
 if(imagesx($im)>$max){$scaled=imagescale($im,$max);imagedestroy($im);$im=$scaled;}
 imagepalettetotruecolor($im); imagealphablending($im,false); imagesavealpha($im,true);
 $target=$source.'.webp';
 imagewebp($im,$target,80);imagedestroy($im);
 echo $file->getFilename().': '.$file->getSize().' -> '.filesize($target).PHP_EOL;
}
