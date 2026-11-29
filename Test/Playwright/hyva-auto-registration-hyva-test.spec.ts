import {test, HYVA_THEME} from './lib/hyva-auto-registration';
import {defineHyvaAutoRegistrationTests} from './lib/hyva-auto-registration-tests';

test.describe('Hyva Theme Auto Registration (Hyva)', function () {
    defineHyvaAutoRegistrationTests(HYVA_THEME);
});
