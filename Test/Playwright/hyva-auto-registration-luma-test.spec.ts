import {test, LUMA_THEME} from './lib/hyva-auto-registration';
import {defineHyvaAutoRegistrationTests} from './lib/hyva-auto-registration-tests';

test.describe('Hyva Theme Auto Registration (Luma)', function () {
    defineHyvaAutoRegistrationTests(LUMA_THEME);
});
