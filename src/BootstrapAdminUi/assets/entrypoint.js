/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import './styles/main.scss';

import { initBulkDelete } from './scripts/bulk-delete';
import { initCheckAll } from './scripts/check-all';
import './scripts/menu-search';
import './scripts/sticky-header';

import './scripts/bootstrap';

initBulkDelete(document);
initCheckAll(document);
