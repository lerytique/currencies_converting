<template>
    <div class="container-fluid">
        <ul class="nav nav-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link" :class="{ active: activeTab === 'currencies' }" 
                   @click="activeTab = 'currencies'" href="#">
                    Валюты
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" :class="{ active: activeTab === 'rates' }" 
                   @click="activeTab = 'rates'" href="#">
                    Курсы валют
                </a>
            </li>
        </ul>

        <div v-if="error" class="alert alert-danger" role="alert">
            {{ error }}
        </div>

        <!-- Вкладка валют -->
        <div v-if="activeTab === 'currencies'">
            <div class="card">
                <div class="card-header">
                    <h5>Добавить валюту</h5>
                </div>
                <div class="card-body">
                    <!-- Поиск валют -->
                    <div class="mb-3">
                        <label class="form-label">Поиск валюты через API</label>
                        <div class="position-relative" ref="searchContainer">
                            <input type="text" class="form-control" 
                                   v-model="currencySearchQuery" 
                                   @input="searchCurrencies"
                                   @focus="handleSearchFocus"
                                   @blur="handleSearchBlur"
                                   placeholder="Введите код или название валюты (например, USD или Dollar)">
                            <div v-if="currencySearchLoading" class="position-absolute" style="right: 10px; top: 10px;">
                                <span class="spinner-border spinner-border-sm" role="status"></span>
                            </div>
                            <div v-if="currencySearchResults.length > 0 && showSearchResults && !currencySearchLoading" 
                                 class="list-group position-absolute w-100 border rounded" 
                                 style="z-index: 1050; max-height: 300px; overflow-y: auto; margin-top: 2px;">
                                <button type="button" 
                                        class="list-group-item list-group-item-action" 
                                        v-for="currency in currencySearchResults" 
                                        :key="currency.code"
                                        @mousedown.prevent="selectCurrencyFromSearch(currency)">
                                    <strong>{{ currency.code }}</strong> - {{ currency.name }}
                                    <span v-if="currency.symbol" class="text-muted">({{ currency.symbol }})</span>
                                </button>
                            </div>
                            <div v-if="currencySearchQuery.length > 0 && currencySearchResults.length === 0 && !currencySearchLoading && showSearchResults" 
                                 class="position-absolute w-100 border rounded bg-white p-2" 
                                 style="z-index: 1050; margin-top: 2px;">
                                <small class="text-muted">Ничего не найдено</small>
                            </div>
                        </div>
                        <small class="form-text text-muted">Найдите валюту и выберите её для автозаполнения полей</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <input type="text" class="form-control" v-model="newCurrency.code" 
                                   placeholder="Код (например, USD)" maxlength="3">
                        </div>
                        <div class="col-md-4">
                            <input type="text" class="form-control" v-model="newCurrency.name" 
                                   placeholder="Название (например, US Dollar)">
                        </div>
                        <div class="col-md-3">
                            <input type="text" class="form-control" v-model="newCurrency.symbol" 
                                   placeholder="Символ (например, $)">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary w-100" @click="createCurrency" 
                                    :disabled="loading">
                                Добавить
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>Список валют</h5>
                </div>
                <div class="card-body">
                    <div v-if="loading" class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Загрузка...</span>
                        </div>
                    </div>
                    <div v-else>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Код</th>
                                    <th>Название</th>
                                    <th>Символ</th>
                                    <th>Активна</th>
                                    <th>Дата создания</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="currency in currencies" :key="currency.id">
                                    <td v-if="editingCurrency?.id !== currency.id">{{ currency.code }}</td>
                                    <td v-else>
                                        <input type="text" class="form-control form-control-sm" 
                                               v-model="editingCurrency.code" disabled>
                                    </td>
                                    <td v-if="editingCurrency?.id !== currency.id">{{ currency.name }}</td>
                                    <td v-else>
                                        <input type="text" class="form-control form-control-sm" 
                                               v-model="editingCurrency.name">
                                    </td>
                                    <td v-if="editingCurrency?.id !== currency.id">{{ currency.symbol || '-' }}</td>
                                    <td v-else>
                                        <input type="text" class="form-control form-control-sm" 
                                               v-model="editingCurrency.symbol">
                                    </td>
                                    <td v-if="editingCurrency?.id !== currency.id">
                                        <span :class="currency.isActive ? 'badge bg-success' : 'badge bg-secondary'">
                                            {{ currency.isActive ? 'Да' : 'Нет' }}
                                        </span>
                                    </td>
                                    <td v-else>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" 
                                                   v-model="editingCurrency.isActive">
                                        </div>
                                    </td>
                                    <td>{{ currency.createdAt }}</td>
                                    <td v-if="editingCurrency?.id !== currency.id">
                                        <button class="btn btn-sm btn-primary" @click="startEdit(currency)">
                                            Редактировать
                                        </button>
                                        <button class="btn btn-sm btn-danger" @click="deleteCurrency(currency.id)">
                                            Удалить
                                        </button>
                                    </td>
                                    <td v-else>
                                        <button class="btn btn-sm btn-success" @click="updateCurrency(editingCurrency)">
                                            Сохранить
                                        </button>
                                        <button class="btn btn-sm btn-secondary" @click="cancelEdit">
                                            Отмена
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Вкладка курсов -->
        <div v-if="activeTab === 'rates'">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>Курсы валют</h5>
                    <div>
                        <input type="date" class="form-control" v-model="selectedDate" 
                               @change="loadExchangeRates">
                        <div class="d-flex gap-2 mt-2">
                            <button class="btn btn-sm btn-primary" @click="loadExchangeRates" :disabled="loading">
                                Загрузить
                            </button>
                            <button class="btn btn-sm btn-success" @click="updateExchangeRates" :disabled="loading">
                                Обновить курсы
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div v-if="loading" class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Загрузка...</span>
                        </div>
                    </div>
                    <div v-else>
                        <div v-if="exchangeRates.length === 0" class="alert alert-info">
                            Курсы валют на выбранную дату не найдены. 
                            Нажмите кнопку "Обновить курсы" для загрузки курсов с API.
                        </div>
                        <div v-else class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Базовая валюта</th>
                                        <th>Целевая валюта</th>
                                        <th>Курс</th>
                                        <th>Дата</th>
                                        <th>Обновлено</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="rate in exchangeRates" :key="rate.id">
                                        <td>
                                            <strong>{{ rate.baseCurrency.code }}</strong> - {{ rate.baseCurrency.name }}
                                        </td>
                                        <td>
                                            <strong>{{ rate.targetCurrency.code }}</strong> - {{ rate.targetCurrency.name }}
                                        </td>
                                        <td><strong>{{ parseFloat(rate.rate).toFixed(4) }}</strong></td>
                                        <td>{{ rate.date }}</td>
                                        <td>{{ rate.updatedAt }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';

export default {
    data() {
        return {
            activeTab: 'currencies',
            currencies: [],
            exchangeRates: [],
            selectedDate: new Date().toISOString().split('T')[0],
            loading: false,
            error: null,
            newCurrency: {
                code: '',
                name: '',
                symbol: ''
            },
            editingCurrency: null,
            currencySearchQuery: '',
            currencySearchResults: [],
            showSearchResults: false,
            searchTimeout: null,
            currencySearchLoading: false,
            searchContainer: null
        };
    },
    mounted() {
        this.loadCurrencies();
        this.loadExchangeRates();
        
        // Закрывать выпадающий список при клике вне его
        document.addEventListener('click', (e) => {
            const searchContainer = this.$refs.searchContainer;
            if (searchContainer && !searchContainer.contains(e.target)) {
                this.showSearchResults = false;
            }
        });
    },
    methods: {
        async loadCurrencies() {
            this.loading = true;
            this.error = null;
            try {
                const response = await axios.get('/admin/currencies');
                this.currencies = response.data;
            } catch (error) {
                this.error = 'Ошибка загрузки валют: ' + (error.response?.data?.error || error.message);
            } finally {
                this.loading = false;
            }
        },
        async loadExchangeRates() {
            this.loading = true;
            this.error = null;
            try {
                const response = await axios.get('/admin/exchange-rates', {
                    params: { date: this.selectedDate }
                });
                this.exchangeRates = response.data.rates || [];
            } catch (error) {
                this.error = 'Ошибка загрузки курсов: ' + (error.response?.data?.error || error.message);
            } finally {
                this.loading = false;
            }
        },
        async updateExchangeRates() {
            if (!confirm(`Обновить курсы валют за ${this.selectedDate}? Это может занять некоторое время.`)) {
                return;
            }
            this.loading = true;
            this.error = null;
            try {
                const response = await axios.post('/admin/exchange-rates/update', {
                    date: this.selectedDate
                });
                if (response.data.success) {
                    alert(`Курсы успешно обновлены! Обновлено курсов: ${response.data.updatedCount}`);
                    await this.loadExchangeRates();
                } else {
                    this.error = 'Ошибка обновления курсов: ' + (response.data.error || 'Неизвестная ошибка');
                }
            } catch (error) {
                this.error = 'Ошибка обновления курсов: ' + (error.response?.data?.error || error.message);
            } finally {
                this.loading = false;
            }
        },
        async createCurrency() {
            if (!this.newCurrency.code || !this.newCurrency.name) {
                this.error = 'Заполните обязательные поля: код и название';
                return;
            }
            this.loading = true;
            this.error = null;
            try {
                await axios.post('/admin/currencies', this.newCurrency);
                this.newCurrency = { code: '', name: '', symbol: '' };
                this.currencySearchQuery = '';
                this.currencySearchResults = [];
                await this.loadCurrencies();
            } catch (error) {
                this.error = 'Ошибка создания валюты: ' + (error.response?.data?.error || error.message);
            } finally {
                this.loading = false;
            }
        },
        async updateCurrency(currency) {
            this.loading = true;
            this.error = null;
            try {
                await axios.put(`/admin/currencies/${currency.id}`, currency);
                this.editingCurrency = null;
                await this.loadCurrencies();
            } catch (error) {
                this.error = 'Ошибка обновления валюты: ' + (error.response?.data?.error || error.message);
            } finally {
                this.loading = false;
            }
        },
        async deleteCurrency(id) {
            if (!confirm('Вы уверены, что хотите удалить эту валюту?')) {
                return;
            }
            this.loading = true;
            this.error = null;
            try {
                await axios.delete(`/admin/currencies/${id}`);
                await this.loadCurrencies();
            } catch (error) {
                this.error = 'Ошибка удаления валюты: ' + (error.response?.data?.error || error.message);
            } finally {
                this.loading = false;
            }
        },
        startEdit(currency) {
            this.editingCurrency = { ...currency };
        },
        cancelEdit() {
            this.editingCurrency = null;
        },
        handleSearchFocus() {
            this.showSearchResults = true;
            const query = this.currencySearchQuery.trim();
            if (query.length > 0) {
                this.searchCurrencies();
            }
        },
        handleSearchBlur(event) {
            // Задержка для обработки клика на результат (mousedown срабатывает раньше blur)
            setTimeout(() => {
                // Проверяем, что фокус действительно ушел с поля поиска и не перешел на результат
                const activeElement = document.activeElement;
                const searchContainer = this.$refs.searchContainer;
                if (searchContainer && !searchContainer.contains(activeElement)) {
                    this.showSearchResults = false;
                }
            }, 150);
        },
        async searchCurrencies() {
            // Отменяем предыдущий запрос, если он еще выполняется
            if (this.searchTimeout) {
                clearTimeout(this.searchTimeout);
            }

            const query = this.currencySearchQuery.trim();
            
            // Поиск с 1 символа (как LIKE в БД)
            if (query.length < 1) {
                this.currencySearchResults = [];
                this.currencySearchLoading = false;
                this.showSearchResults = false;
                return;
            }

            this.currencySearchLoading = true;
            this.showSearchResults = true;

            // Мгновенный поиск без задержки (как LIKE в БД)
            try {
                const response = await axios.get('/admin/currencies/search', {
                    params: { q: query, limit: 20 }
                });
                console.log('Search response:', response.data); // Для отладки
                if (response.data.success) {
                    this.currencySearchResults = response.data.results || [];
                    if (this.currencySearchResults.length === 0) {
                        console.log('No results found for query:', query);
                    }
                } else {
                    console.error('Search failed:', response.data.error);
                    this.currencySearchResults = [];
                    this.error = 'Ошибка поиска: ' + (response.data.error || 'Неизвестная ошибка');
                }
            } catch (error) {
                console.error('Ошибка поиска валют:', error);
                console.error('Error response:', error.response?.data);
                this.currencySearchResults = [];
                this.error = 'Ошибка поиска валют: ' + (error.response?.data?.error || error.message);
            } finally {
                this.currencySearchLoading = false;
            }
        },
        selectCurrencyFromSearch(currency) {
            if (!currency || !currency.code) {
                console.error('Invalid currency selected:', currency);
                return;
            }
            
            // Заполняем поля формы
            this.newCurrency = {
                code: currency.code || '',
                name: currency.name || '',
                symbol: currency.symbol || ''
            };
            
            // Очищаем поиск
            this.currencySearchQuery = '';
            this.currencySearchResults = [];
            this.showSearchResults = false;
            this.currencySearchLoading = false;
            
            // Фокус на поле кода валюты для удобства
            this.$nextTick(() => {
                const codeInput = this.$el.querySelector('input[placeholder*="Код"]');
                if (codeInput) {
                    codeInput.focus();
                }
            });
        }
    }
};
</script>

