<?php echo implode(',', array_map(fn($r)=>array_values((array)$r)[0], DB::select("SHOW TABLES LIKE 'assignment_%'")));
