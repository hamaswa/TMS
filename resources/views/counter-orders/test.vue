<template>

    <form @submit.prevent="submitLead">
        1.
        <input type="text" v-model.trim="form.fullName" />
        <input type="email" v-model.trim="form.email" />
        <span v-if="errors.email">{{ errors.email }}</span>
        <input type="number" v-model.number="form.budget" />
        <input type="radio" name="billingCycle" value="monthly" v-model="form.billingCycle" />
        <label for="monthly">monthly</label>
        <input type="radio" name="billingCycle" value="yearly" v-model="form.billingCycle" />
        <label for="yearly">yearly</label>

        <input type="checkbox" name="modules" value="leads" v-model="form.modules" />
        <label for="leads">Leads</label>

        <input type="checkbox" name="modules" value="activities" v-model="form.modules" />
        <label for="activities">Activities</label>

        <input type="checkbox" name="modules" value="deals" v-model="form.modules" />
        <label for="deals">Deals</label>
        <button type="submit">Add Lead</button>

    </form>

    <pre>{{ form.modules.join(', ') }}</pre>

    <div v-for="lead in leads" :key="lead.id">
        {{ lead.fullName }} (${{ lead.budget }})
    </div>
</template>


<script>
export default {
    data() {
        return {
            form: {
                fullName: '',
                email: '',
                budget: null,
                billingCycle: 'monthly', // radio: 'monthly' | 'yearly'
                modules: ['leads'],
            },
            errors: {},
            leads: [],
        };
    },

    methods: {
        validateForm() {
            this.errors = {};

            if(!this.form.email){
                return this.errors.email = 'email is required'
            }
        },
        submitLead() {
            this.validateForm();
            this.errors = {};
            this.leads = {'id': Date.now(), ...this.form}
            console.log(this.leads)
            this.resetForm()

        },
        resetForm() {
            this.form = {
                fullName: '',
                email: '',
                budget: null
            };
        }
    }
}
</script>
