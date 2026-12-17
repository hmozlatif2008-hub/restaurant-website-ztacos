<?php
declare(strict_types=1);
$uri=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
if(preg_match('#(?:^|/)api(?:/|$)#',$uri)) { require dirname(__DIR__).'/backend/public/index.php'; return true; }
if(preg_match('#/uploads/([a-f0-9]{32}\.(?:jpg|png|webp))$#i',$uri,$match)) {
    $file=dirname(__DIR__).'/backend/public/uploads/'.$match[1];
    if(!is_file($file)){http_response_code(404);exit;}
    header('Content-Type: '.(new finfo(FILEINFO_MIME_TYPE))->file($file));header('X-Content-Type-Options: nosniff');readfile($file);exit;
}
$dist=dirname(__DIR__).'/dist';$html=@file_get_contents($dist.'/index.html')?:'';$base='/';if(preg_match('/<base href="([^\"]+)"/',$html,$m))$base=$m[1];$prefix=rtrim($base,'/');if($prefix!==''&&str_starts_with($uri,$prefix.'/'))$uri=substr($uri,strlen($prefix));$relative=rawurldecode(ltrim($uri,'/'));
if(str_contains($relative,"\0")||in_array('..',explode('/',str_replace('\\','/',$relative)),true)){http_response_code(400);exit;}
$file=$dist.($relative?'/'.$relative:'');$realFile=realpath($file);$realDist=realpath($dist);
if($relative!==''&&$realFile!==false&&$realDist!==false&&str_starts_with($realFile,$realDist.DIRECTORY_SEPARATOR)&&is_file($realFile)){
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($realFile)?:'application/octet-stream';
    if(str_ends_with(strtolower($realFile),'.js'))$mime='text/javascript; charset=utf-8';
    elseif(str_ends_with(strtolower($realFile),'.css'))$mime='text/css; charset=utf-8';
    header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');readfile($realFile);exit;
}
header('Content-Type: text/html; charset=utf-8');readfile($dist.'/index.html');
