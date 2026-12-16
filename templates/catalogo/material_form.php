<?= $v->encabezado($m ? 'Editar material' : 'Registrar material', $m ? $m->titulo : 'Complete los datos del nuevo material bibliográfico.') ?>
<?php if ($errores): ?><div class="aviso aviso-error">Revise los campos marcados.</div><?php endif; ?>
<?php if ($duplicado): ?>
  <div class="aviso aviso-info">El código ya está registrado para «<?= $v->e($duplicado['titulo']) ?>».
    Si se trata de más ejemplares del mismo libro, no cree un registro nuevo:
    <a href="<?= $v->e($v->url('material_form', ['id' => $duplicado['id']])) ?>">aumente la cantidad en ese material</a>.</div>
<?php endif; ?>
<form method="post" class="tarjeta formulario" action="<?= $v->e($v->url('material_form')) ?>" novalidate>
  <?= $v->csrfCampo() ?>
  <input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="grupo-form-titulo"><?= $v->icono('book') ?> Datos bibliográficos</div>
  <div class="rejilla-form">
    <label class="col-2">Título *<input name="titulo" id="f-titulo" value="<?= $v->e($d['titulo']) ?>" required maxlength="255"><?= $v->errorCampo($errores, 'titulo') ?></label>
    <label>Autor<input name="autor" value="<?= $v->e($d['autor']) ?>" maxlength="200"></label>
    <label>Editorial<input name="editorial" value="<?= $v->e($d['editorial']) ?>" maxlength="150"></label>
    <label>Año<input name="anio" id="f-anio" value="<?= $v->e($d['anio']) ?>" inputmode="numeric" maxlength="4"><?= $v->errorCampo($errores, 'anio') ?></label>
    <label>Área
      <input name="area" id="f-area" value="<?= $v->e($d['area']) ?>" list="lista-areas" maxlength="80">
      <datalist id="lista-areas"><?php foreach ($areas as $a) echo '<option value="' . $v->e($a) . '">'; ?></datalist>
    </label>
    <label>Nivel / grado
      <input name="nivel" value="<?= $v->e($d['nivel']) ?>" list="lista-niveles" maxlength="40">
      <datalist id="lista-niveles"><?php foreach ($niveles as $n) echo '<option value="' . $v->e($n) . '">'; ?></datalist>
    </label>
    <label>Tema<input name="tema" value="<?= $v->e($d['tema']) ?>" maxlength="150"></label>
    <label>Tipo de material (define el plazo de préstamo)
      <select name="tipo_material_id"><option value="">— Sin especificar —</option>
        <?php foreach ($tipos as $t): ?>
          <option value="<?= (int)$t->id ?>" <?= (string)$t->id === (string)$d['tipo_material_id'] ? 'selected' : '' ?>><?= $v->e($t->nombre) ?></option>
        <?php endforeach; ?>
      </select><?= $v->errorCampo($errores, 'tipo_material_id') ?>
    </label>
    <label class="col-2">Descripción<textarea name="descripcion" rows="3" maxlength="2000"><?= $v->e($d['descripcion']) ?></textarea></label>
  </div>
  <fieldset>
    <legend>Código e inventario</legend>
    <div class="rejilla-form">
      <label>Código *
        <span class="con-boton">
          <input name="codigo" id="f-codigo" value="<?= $v->e($d['codigo']) ?>" required maxlength="40" class="mono" data-id="<?= (int)$id ?>">
          <button type="button" class="btn" id="btn-sugerir">Sugerir</button>
        </span>
        <small id="codigo-estado" class="ayuda">Use el código que ya tiene el libro. Si no tiene, pulse «Sugerir».</small>
        <?= $v->errorCampo($errores, 'codigo') ?>
      </label>
      <label>Cantidad de ejemplares *<input name="cantidad_total" type="number" min="1" value="<?= $v->e($d['cantidad_total']) ?>" required><?= $v->errorCampo($errores, 'cantidad_total') ?>
        <small class="ayuda">Todas las copias del mismo libro comparten este código.</small></label>
      <label>Ubicación física<input name="ubicacion" value="<?= $v->e($d['ubicacion']) ?>" maxlength="80" placeholder="Ej.: Estante C-02"></label>
      <?php if ($m): ?>
      <label>Estado del registro
        <select name="activo"><option value="1" <?= $d['activo'] ? 'selected' : '' ?>>Activo</option><option value="0" <?= !$d['activo'] ? 'selected' : '' ?>>Inactivo (no se presta; conserva historial)</option></select>
      </label>
      <?php endif; ?>
    </div>
    <?php if ($m): ?><p class="nota">Para registrar ejemplares deteriorados, perdidos o recuperados use <a href="<?= $v->e($v->url('material_estado', ['id' => $id])) ?>">Estados y cantidades</a>.</p><?php endif; ?>
  </fieldset>
  <div class="botonera">
    <a class="btn" href="<?= $v->e($m ? $v->url('material_ver', ['id' => $id]) : $v->url('catalogo')) ?>">Cancelar</a>
    <button class="btn btn-primario">Guardar</button>
  </div>
</form>
