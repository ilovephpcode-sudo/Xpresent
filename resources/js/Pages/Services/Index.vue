<template>
    <div class="min-h-screen bg-gray-100 py-8">
        <div class="max-w-4xl mx-auto px-4">
            <h1 class="text-3xl font-bold text-gray-900 mb-8">Бронирование услуг</h1>

            <!-- Список услуг -->
            <div v-if="!selectedService" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div
                    v-for="service in services"
                    :key="service.id"
                    class="bg-white rounded-lg shadow-md p-6 cursor-pointer hover:shadow-lg transition-shadow"
                    @click="selectService(service)"
                >
                    <h3 class="text-xl font-semibold text-gray-800">{{ service.name }}</h3>
                    <p class="text-gray-600 mt-2">{{ service.description }}</p>
                    <p class="text-sm text-gray-500 mt-2">Длительность: {{ service.duration }} минут</p>
                </div>
            </div>

            <!-- Календарь и слоты -->
            <div v-if="selectedService" class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-semibold">{{ selectedService.name }}</h2>
                    <button
                        @click="backToServices"
                        class="text-blue-600 hover:text-blue-800 font-medium"
                    >
                        ← Назад к услугам
                    </button>
                </div>
                <div class="flex items-center justify-between mb-6">
                    <p class="text-gray-600 mt-2">{{ selectedService.description }}</p>
                    <p class="text-sm text-gray-500 mt-2">Длительность: {{ selectedService.duration }} минут</p>
                </div>

                <!-- Недельный календарь -->
                <div class="mb-8">
                    <h3 class="text-lg font-medium mb-4">Выберите день</h3>
                    <div class="grid grid-cols-7 gap-2">
                        <div
                            v-for="day in calendarDays"
                            :key="day.date"
                            @click="selectDay(day)"
                            :class="[
                'p-3 text-center rounded-lg cursor-pointer border-2 transition-colors',
                selectedDay?.date === day.date
                  ? 'border-blue-500 bg-blue-50'
                  : 'border-gray-200 hover:border-blue-300'
              ]"
                        >
                            <div class="text-sm text-gray-600">{{ day.dayName }}</div>
                            <div class="font-medium">{{ day.formattedDate }}</div>
                        </div>
                    </div>
                </div>

                <!-- Доступные слоты -->
                <div v-if="selectedDay && timeSlots.length > 0">
                    <h3 class="text-lg font-medium mb-4">Доступное время</h3>
                    <div class="grid grid-cols-3 md:grid-cols-4 gap-3">
                        <button
                            v-for="slot in timeSlots"
                            :key="slot.datetime"
                            @click="selectSlot(slot)"
                            :disabled="!slot.available"
                            :class="[
                'p-3 rounded-lg text-center border-2 transition-colors',
                slot.available
                  ? selectedSlot?.datetime === slot.datetime
                    ? 'border-blue-500 bg-blue-500 text-white'
                    : 'border-green-200 bg-green-50 hover:border-green-400 text-green-800'
                  : 'border-gray-200 bg-gray-100 text-gray-400 cursor-not-allowed'
              ]"
                        >
                            {{ slot.time }}
                        </button>
                    </div>

                    <!-- Форма бронирования -->
                    <div v-if="selectedSlot" class="mt-8 p-6 bg-gray-50 rounded-lg">
                        <h3 class="text-lg font-medium mb-4">Данные для бронирования</h3>
                        <form @submit.prevent="submitBooking">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Имя
                                    </label>
                                    <input
                                        v-model="bookingForm.customer_name"
                                        type="text"
                                        required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Телефон
                                    </label>
                                    <input
                                        v-model="bookingForm.customer_phone"
                                        type="tel"
                                        required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>
                            </div>
                            <button
                                type="submit"
                                :disabled="loading"
                                class="mt-6 w-full bg-blue-600 text-white py-3 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-50"
                            >
                                {{ loading ? 'Бронируем...' : 'Забронировать' }}
                            </button>
                        </form>
                    </div>
                </div>

                <div v-else-if="selectedDay" class="text-center py-8 text-gray-500">
                    На выбранный день нет доступных слотов
                </div>
            </div>
        </div>

        <!-- Модальное окно успешного бронирования -->
        <div v-if="showSuccessModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-lg p-6 max-w-md w-full">
                <div class="text-center">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-2">Бронирование успешно!</h3>
                    <p class="text-gray-600 mb-6">Мы ждем вас в указанное время</p>
                    <button
                        @click="closeSuccessModal"
                        class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'

export default {
    props: {
        services: Array
    },
    setup(props) {
        const selectedService = ref(null)
        const selectedDay = ref(null)
        const selectedSlot = ref(null)
        const timeSlots = ref([])
        const loading = ref(false)
        const showSuccessModal = ref(false)

        const bookingForm = ref({
            customer_name: '',
            customer_phone: ''
        })

        // Генерация 30 дней
        const calendarDays = computed(() => {
            const days = []
            const today = new Date('2025-10-13') //начальная дата

            for (let i = 0; i < 30; i++) {
                const date = new Date(today)
                date.setDate(today.getDate() + i)

                days.push({
                    date: date.toISOString().split('T')[0],
                    dayName: date.toLocaleDateString('ru-RU', { weekday: 'short' }),
                    formattedDate: date.toLocaleDateString('ru-RU', { day: 'numeric', month: 'short' })
                })
            }

            return days
        })

        const selectService = (service) => {
            selectedService.value = service
            selectedDay.value = null
            selectedSlot.value = null
            timeSlots.value = []
        }

        const backToServices = () => {
            selectedService.value = null
            selectedDay.value = null
            selectedSlot.value = null
        }

        const selectDay = async (day) => {
            selectedDay.value = day
            selectedSlot.value = null

            try {
                const response = await axios.get(`/services/${selectedService.value.id}/slots`, {
                    params: { date: day.date }
                })
                timeSlots.value = response.data.slots
            } catch (error) {
                console.error('Error fetching slots:', error)
                timeSlots.value = []
            }
        }

        const selectSlot = (slot) => {
            if (slot.available) {
                selectedSlot.value = slot
            }
        }

        const submitBooking = async () => {
            if (!selectedSlot.value || !selectedService.value) return

            loading.value = true

            try {
                await axios.post('/bookings', {
                    service_id: selectedService.value.id,
                    customer_name: bookingForm.value.customer_name,
                    customer_phone: bookingForm.value.customer_phone,
                    start_time: selectedSlot.value.datetime
                })

                showSuccessModal.value = true
                bookingForm.value = { customer_name: '', customer_phone: '' }
            } catch (error) {
                if (error.response?.data?.error) {
                    alert(error.response.data.error)
                } else {
                    alert('Произошла ошибка при бронировании')
                }
            } finally {
                loading.value = false
            }
        }

        const closeSuccessModal = () => {
            showSuccessModal.value = false
            backToServices()
        }

        return {
            selectedService,
            selectedDay,
            selectedSlot,
            timeSlots,
            loading,
            showSuccessModal,
            bookingForm,
            calendarDays,
            selectService,
            backToServices,
            selectDay,
            selectSlot,
            submitBooking,
            closeSuccessModal
        }
    }
}
</script>
