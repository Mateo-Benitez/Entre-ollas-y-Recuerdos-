<?php

use Psr\Http\Message\UploadedFileInterface;

/*
 * Fotos de los platos, logo y portada. Se validan, se achican con la extensión GD
 * (viene activada en XAMPP) y se guardan en public/uploads.
 */

const UPLOAD_DIR = __DIR__ . "/../../public/uploads";
const IMAGE_NAME_PATTERN = "/^[a-z]+-\d+-[a-f0-9]{12}\.(webp|jpg)$/";

/** URL pública de una foto guardada. */
function image_url(?string $file): ?string
{
  return $file ? url("/uploads/" . rawurlencode($file)) : null;
}

/**
 * Procesa una foto subida y devuelve el nombre del archivo guardado (o null si no se subió nada).
 */
function save_uploaded_image(?UploadedFileInterface $file, int $maxWidth = 1200, int $maxHeight = 1200, string $prefix = "img"): ?string
{
  if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
    return null;
  }
  if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
    throw ApiError::badRequest("La imagen es demasiado pesada. Probá con una foto más liviana.");
  }
  if ($file->getError() !== UPLOAD_ERR_OK) {
    throw ApiError::badRequest("No se pudo subir la imagen.");
  }
  if (($file->getSize() ?? 0) > 10 * 1024 * 1024) {
    throw ApiError::badRequest("La imagen es demasiado pesada (máximo 10 MB).");
  }
  if (!function_exists("imagecreatefromstring")) {
    throw new ApiError("Falta activar la extensión GD de PHP (en XAMPP: php.ini → extension=gd).", 500);
  }

  $data = (string) $file->getStream();
  $info = @getimagesizefromstring($data);
  $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];

  if ($info === false || !in_array($info[2], $allowed, true)) {
    throw ApiError::badRequest("Formato de imagen no permitido. Usá JPG, PNG o WEBP.");
  }
  if ($info[0] * $info[1] > 40000000) {
    throw ApiError::badRequest("La imagen tiene demasiados píxeles.");
  }

  $source = @imagecreatefromstring($data);
  if ($source === false) {
    throw ApiError::badRequest("No se pudo procesar la imagen. Probá con otra foto.");
  }

  // Respeta la orientación de las fotos sacadas con el celular
  if ($info[2] === IMAGETYPE_JPEG && function_exists("exif_read_data")) {
    $exif = @exif_read_data("data://image/jpeg;base64," . base64_encode($data));
    $rotation = [3 => 180, 6 => -90, 8 => 90][$exif["Orientation"] ?? 1] ?? 0;
    if ($rotation !== 0) {
      $rotated = imagerotate($source, $rotation, 0);
      if ($rotated !== false) {
        imagedestroy($source);
        $source = $rotated;
      }
    }
  }

  $width = imagesx($source);
  $height = imagesy($source);
  $scale = min(1, $maxWidth / $width, $maxHeight / $height);
  $newWidth = max(1, (int) round($width * $scale));
  $newHeight = max(1, (int) round($height * $scale));

  $canvas = imagecreatetruecolor($newWidth, $newHeight);
  imagealphablending($canvas, false);
  imagesavealpha($canvas, true);
  imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
  imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
  imagedestroy($source);

  if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0775, true);
  }

  $webp = function_exists("imagewebp");
  $name = sprintf("%s-%d-%s.%s", $prefix, time(), bin2hex(random_bytes(6)), $webp ? "webp" : "jpg");
  $path = UPLOAD_DIR . "/" . $name;

  if ($webp) {
    $saved = imagewebp($canvas, $path, 80);
  } else {
    $background = imagecreatetruecolor($newWidth, $newHeight);
    imagefill($background, 0, 0, imagecolorallocate($background, 255, 255, 255));
    imagecopy($background, $canvas, 0, 0, 0, 0, $newWidth, $newHeight);
    $saved = imagejpeg($background, $path, 82);
    imagedestroy($background);
  }
  imagedestroy($canvas);

  if (!$saved) {
    throw new ApiError("No se pudo guardar la imagen. Revisá que la carpeta public/uploads tenga permisos de escritura.", 500);
  }

  return $name;
}

function delete_image(?string $name): void
{
  if ($name !== null && preg_match(IMAGE_NAME_PATTERN, $name)) {
    @unlink(UPLOAD_DIR . "/" . $name);
  }
}
