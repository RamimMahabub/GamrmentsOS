import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { format, fromKg } from './math';
import { registerCutting } from './cutting';
import { registerForms } from './forms';
import { registerSewing } from './sewing';
import { registerZeroClear } from './zero-clear';
import { registerExcelExport } from './excel-export';

window.Alpine = Alpine;
window.GarmentMath = { format, fromKg };
registerForms(Alpine);
registerCutting(Alpine);
registerSewing(Alpine);
registerZeroClear();
registerExcelExport(Alpine);
Livewire.start();
