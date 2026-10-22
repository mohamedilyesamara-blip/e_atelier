<template>
  <q-page class="">
    
    <q-btn
      label="Tester Laravel"
      @click="testLaravel"
    />

    <!-- *************************** COUVERTURES ***************************  -->
      <CoverOne
        :data_covers = "data_covers"
      />
    <!-- ************************** CONTAINER *******************************  -->
    <div class="col-12" style="max-width:1300px; margin:auto; ">
    
      <div class="q-mx-xl q-py-xl">

        <!--Tendances-->
        <div class="text-h3 q-px-md q-py-md text-primary">Tendances</div>
        <div class="row">
          <div v-for="(tendance,index) in tendances" :key="index" class="col-xs-12 col-sm-6 q-pa-md">
            <ProductOne 
              :title = "tendance.title"
              :description = "tendance.description"
              :image = "tendance.image"
            />
          </div>
        </div>

        <!--Nouveaux-->
        <div class="text-h3 q-px-md q-py-md text-primary q-mt-xl">Nouveaux</div>
        <div class="row">
          <div class="col-4 q-px-md q-py-md" v-for="(newp,index) in news" :key="index">
            <ProductTwo
              :title = "newp.title"
              :price = "newp.price"
              :image = "newp.image"
            />
          </div>
        </div>

      </div>

      <!--Collection-->    
      <CoverTwo
        :data_cover = "data_cover"
      />

    
      <!--Populaires-->
      <div class="text-h3 q-px-md q-py-md text-primary q-mt-xl">Populaires</div>
      <div class="row">
        <div class="col-4 q-px-md q-py-md" v-for="(popular,index) in populars" :key="index">
          <ProductTwo
            :title = "popular.title"
            :price = "popular.price"
            :image = "popular.image"
          />
        </div>
      </div>
      
      <!--Avis-->
      <CommentOne
        :data_comments = "data_comments"
      />
      
    </div>
    
  </q-page>
</template>

<script>
import { faker } from '@faker-js/faker';
import ProductOne from '../components/ProductOne.vue'
import ProductTwo from '../components/ProductTwo.vue'
import CoverOne from '../components/covers/CoverOne.vue'
import CoverTwo from '../components/covers/CoverTwo.vue'
import CommentOne from '../components/comments/CommentOne.vue'
import { api } from 'src/boot/axios'

//console.log(faker.lorem.sentence())
export default {
  setup () {

    const testLaravel = async () => {
      const response = await api.get('/test')
      console.log("data : ", response.data)
    }
    return { 
      data_covers : [
        {
          id : 1,
          url : "/images/cover2.png"
        },
        {
          id : 2,
          url : "/images/cover1.png"
        }
      ],
      data_cover : {
        title : "NOUVELLE COLLECTION",
        description : "Découverez notre nouvelle collection",
        image : "/images/cover3.png"
      },
      data_comments : [
        {
          id :"1",
          name : "Emma",
          text : "C'est ma boutique préférée pour trouver des pièces uniques et stylées. Je trouve toujours quelque chose qui correspond parfaitement à mon style. Leur service client est également incroyablement attentionné.",
          image : "/images/temoin1.jpg"
        },
        {
          id :"2",
          name : "Carla",
          text : faker.lorem.sentence(),
          image : "/images/temoin1.jpg"
        },
        {
          id :"3",
          name : "Lucie",
          text : faker.lorem.sentence(),
          image : "/images/temoin1.jpg"
        }
      ],
      tendances:[
        {
          title : "Robe "+faker.color.human(),
          description : faker.lorem.sentence(),
          image : "/images/product1.jpg"
        },
        {
          title : "Robe "+faker.color.human(),
          description : faker.lorem.sentence(),
          image : "/images/product2.jpg"
        },
        {
          title : "Robe "+faker.color.human(),
          description : faker.lorem.sentence(),
          image : "/images/product3.jpg"
        },
        {
          title : "Robe "+faker.color.human(),
          description : faker.lorem.sentence(),
          image : "/images/product4.jpg"
        }
      ],
      news:[
        {
          title : "Robe "+faker.color.human(),
          price : "3000",
          image : "/images/product5.jpg"
        },
        {
          title : "Robe "+faker.color.human(),
          price : "3000",
          image : "/images/product6.jpg"
        },
        {
          title : "Robe "+faker.color.human(),
          price : "3000",
          image : "/images/product7.jpg"
        }
      ],
      populars:[
        {
          title : "Robe "+faker.color.human(),
          price : "3000",
          image : "/images/product2.jpg"
        },
        {
          title : "Robe "+faker.color.human(),
          price : "3000",
          image : "/images/product4.jpg"
        },
        {
          title : "Robe "+faker.color.human(),
          price : "3000",
          image : "/images/product8.jpg"
        }
      ],
      testLaravel
    }
  },
  components : {
      ProductOne,
      ProductTwo,
      CoverOne,
      CoverTwo,
      CommentOne
  }
}
</script>

<style scoped>
  .custom-footer {
    font-family: 'Poppins', sans-serif;
  }
</style>
